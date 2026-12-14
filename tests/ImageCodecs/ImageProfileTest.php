<?php

declare(strict_types=1);

namespace PDF\Reading\Tests\ImageCodecs;

use PDF\Reading\DocumentReader;
use PDF\Reading\EncodedStream;
use PDF\Reading\FileBytes;
use PDF\Reading\ImageCodecs\AutomaticDecoder;
use PDF\Reading\ImageCodecs\CodecLimit;
use PDF\Reading\ImageCodecs\CodecRequest;
use PDF\Reading\ImageCodecs\CodecUnavailable;
use PDF\Reading\ImageCodecs\GhostscriptDecoder;
use PDF\Reading\ImageCodecs\ImageLimits;
use PDF\Reading\ImageCodecs\Jbig2Header;
use PDF\Reading\ImageCodecs\JpegHeader;
use PDF\Reading\ImageCodecs\JpxHeader;
use PDF\Reading\ImageCodecs\NativeProcess;
use PDF\Reading\ImageCodecs\NativeTools;
use PDF\Reading\ImageCodecs\PhpDecoder;
use PDF\Reading\ParseException;
use PDF\Reading\Security\StandardPasswordAuthentication;
use PDF\Security\PreparedPassword;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImageProfileTest extends TestCase
{
    private const MISSING_NATIVE_CAPABILITY = 'The installed Ghostscript lacks the required image filter or revision for this profile.';

    public static function cases(): iterable
    {
        foreach (json_decode(file_get_contents(__DIR__ . '/Fixtures/manifest.json'), true, flags: JSON_THROW_ON_ERROR)['cases'] as $case) {
            yield $case['file'] => [$case];
        }
    }

    public static function nativeCases(): iterable
    {
        foreach (self::cases() as $file => [$case]) {
            if ($case['native']) {
                yield $file => [$case];
            }
        }
    }

    #[DataProvider('cases')]
    public function testNativeProfileDecisionPrecedesDecoding(array $case): void
    {
        $header = $case['filter'] === 'JPXDecode' ? new JpxHeader() : new Jbig2Header();
        if (!$case['native']) {
            $this->expectException(CodecUnavailable::class);
        }
        $description = $header->read($this->request($case));
        self::assertGreaterThan(0, $description->width);
        self::assertGreaterThan(0, $description->height);
    }

    #[DataProvider('cases')]
    public function testPhpPlanesMatchIndependentOrNormativeReferenceExactly(array $case): void
    {
        $this->phpAvailable();
        $image = (new PhpDecoder())->decode($this->request($case));
        if ($case['filter'] === 'JBIG2Decode') {
            self::assertSame($case['samplesSha256'], hash('sha256', $image->components[0]->bytes));
            self::assertSame([$case['width'], $case['height'], 1, false], [$image->width, $image->height, $image->components[0]->precision, $image->components[0]->signed]);
            return;
        }
        $expected = json_decode(file_get_contents(__DIR__ . '/Fixtures/' . $case['expected']), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([$expected['width'], $expected['height'], $expected['x0'], $expected['y0']], [$image->width, $image->height, $image->originX, $image->originY]);
        self::assertCount(count($expected['components']), $image->components);
        foreach ($image->components as $index => $plane) {
            $reference = $expected['components'][$index];
            self::assertSame(
                [$reference['width'], $reference['height'], $reference['precision'], $reference['signed'], $reference['dx'], $reference['dy'], $reference['x0'], $reference['y0'], $reference['alpha'] ?? 'none'],
                [$plane->width, $plane->height, $plane->precision, $plane->signed, $plane->separationX, $plane->separationY, $plane->originX, $plane->originY, $plane->alpha]
            );
            $samples = [];
            for ($y = 0; $y < $plane->height; ++$y) {
                for ($x = 0; $x < $plane->width; ++$x) {
                    $samples[] = $plane->sample($x, $y);
                }
            }
            self::assertSame($reference['samples'], $samples);
        }
        if ($case['file'] === 'icc-gray.jp2') {
            self::assertSame('a5b596487c1ecb3b99141141427e6584d63252921a2cc36d8a717d7643414aab', hash('sha256', $image->color->iccProfile));
        }
        if ($case['file'] === 'chroma-key.jpx') {
            self::assertSame([1, 2, 3, 4], $image->chromaKey);
            self::assertSame(['none', 'none', 'none', 'none'], array_map(static fn ($p) => $p->alpha, $image->components));
        }
        if (str_starts_with($case['file'], 'alpha-')) {
            self::assertCount(4, $image->channelDefinitions);
            self::assertSame(3, $image->channelDefinitions[3]->outputChannel);
        }
        if ($case['file'] === 'color-alternatives.jpx') {
            self::assertGreaterThan(1, count($image->color->specifications));
            self::assertNotNull($image->color->selectedSpecification);
            self::assertSame('Lab', $image->color->space);
        }
    }

    public function testEncryptedFilteredGlobalsReachBothBackendsUnchanged(): void
    {
        $this->phpAvailable();
        try {
            NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $case = json_decode(file_get_contents(__DIR__ . '/Fixtures/globals-pdf.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ([new AutomaticDecoder(), new PhpDecoder()] as $backend) {
            foreach (['globals.pdf', 'globals-encrypted.pdf'] as $file) {
                $document = (new DocumentReader(authentication: new StandardPasswordAuthentication(new PreparedPassword('user')), imageDecoder: $backend))
                    ->read(new FileBytes(file_get_contents(__DIR__ . '/Fixtures/' . $file)));
                $stream = $document->resolve($document->catalog()->get('TestImage'));
                self::assertInstanceOf(EncodedStream::class, $stream);
                self::assertSame($case['samplesSha256'], hash('sha256', $document->streamData($stream)));
                self::assertSame($case['encodedSha256'], hash('sha256', $stream->encodedBytes()));
                if ($file === 'globals-encrypted.pdf') {
                    self::assertNotSame($stream->originalEncodedBytes(), $stream->encodedBytes());
                }
            }
        }
    }

    public function testNativeJbig2WithoutEndOfPageRequiresEofCompletionSupport(): void
    {
        $case = ['filter' => 'JBIG2Decode', 'file' => 'text-globals.jb2', 'globals' => 'text-globals.globals'];
        $request = $this->request($case);
        $description = (new Jbig2Header())->read($request);
        self::assertSame(10030, $description->minimumGhostscriptRevision);
        $complete = (new Jbig2Header())->read($this->request(['filter' => 'JBIG2Decode', 'file' => 'generic-t0-tp0.jb2']));
        self::assertSame(0, $complete->minimumGhostscriptRevision);
        try {
            $tools = NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $installed = $this->installedNative($tools);
        // Releases before 10.03.0 lack EOF completion; 10.06.0 removed the PostScript JBIG2Decode filter.
        if ($installed['revision'] < $description->minimumGhostscriptRevision || !in_array('JBIG2Decode', $installed['filters'], true)) {
            $this->expectException(CodecUnavailable::class);
            $this->expectExceptionMessage(self::MISSING_NATIVE_CAPABILITY);
        }
        $image = (new GhostscriptDecoder($tools))->decode($request);
        self::assertSame('6a4875ddaceaa91fb3369f0f6d962f77442daf1b1d97733457d12bcabdf79441', hash('sha256', $image->components[0]->bytes));
    }

    #[DataProvider('nativeCases')]
    public function testInstalledNativeFiltersSelectTheEngineWithoutChangingPlanes(array $case): void
    {
        $this->phpAvailable();
        try {
            $tools = NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $request = $this->request($case);
        $installed = $this->installedNative($tools);
        $minimum = ($case['filter'] === 'JPXDecode' ? new JpxHeader() : new Jbig2Header())->read($request)->minimumGhostscriptRevision;
        $native = in_array($case['filter'], $installed['filters'], true) && $installed['revision'] >= $minimum;
        $automatic = (new AutomaticDecoder(new GhostscriptDecoder($tools), new PhpDecoder()))->decode($request);
        self::assertSame($native ? 'ghostscript' : 'php', $automatic->backend);
        self::assertEquals((new PhpDecoder())->decode($request)->components, $automatic->components);
        if (!$native) {
            // Only a missing capability, reported before any image byte is read, selects PHP.
            $this->expectException(CodecUnavailable::class);
            $this->expectExceptionMessage(self::MISSING_NATIVE_CAPABILITY);
            (new GhostscriptDecoder($tools))->decode($request);
        }
    }

    public function testNativeJbig2ChecksDependencyDepthAcrossGlobalsBeforeExecution(): void
    {
        $directory = __DIR__ . '/Fixtures/';
        $bytes = file_get_contents($directory . 'text-globals.jb2');
        $globals = file_get_contents($directory . 'text-globals.globals');
        $accepted = (new Jbig2Header())->read(new CodecRequest('JBIG2Decode', $bytes, 65536, 65536, 2, globals: $globals));
        self::assertSame([11, 11], [$accepted->width, $accepted->height]);
        $this->expectException(CodecLimit::class);
        $this->expectExceptionMessage('dependency depth');
        (new Jbig2Header())->read(new CodecRequest('JBIG2Decode', $bytes, 65536, 65536, 1, globals: $globals));
    }

    public function testMissingNativeFilterIsAFeatureFailureEvenWithLargeUnreadInput(): void
    {
        try {
            $tools = NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $request = new CodecRequest('DCTDecode', str_repeat('x', 262144), 1048576, 1024, 8);
        $this->expectException(CodecUnavailable::class);
        (new NativeProcess($tools))->run('(%stderr) (w) file (PDFTOOLKIT_CODEC_UNAVAILABLE) writestring quit', $request->bytes, $request, 1024);
    }

    public function testJpxTileBudgetIsCheckedBeforeNativeExecution(): void
    {
        $bytes = file_get_contents(__DIR__ . '/Fixtures/precision-8-signed-0.jp2');
        $siz = strpos($bytes, "\xff\x51");
        $bytes = substr_replace($bytes, pack('NN', 1, 1), $siz + 22, 8);
        $this->expectException(CodecLimit::class);
        (new JpxHeader())->read(new CodecRequest('JPXDecode', $bytes, 65536, 65536, 32, new ImageLimits(maxTiles: 1)));
    }

    public function testNativeJbig2CannotSilentlyIgnoreRegionsAfterEndOfPage(): void
    {
        $bytes = file_get_contents(__DIR__ . '/Fixtures/generic-t0-tp0.jb2');
        $this->expectException(ParseException::class);
        (new Jbig2Header())->read(new CodecRequest('JBIG2Decode', $bytes . pack('NCCCN', 4, 39, 0, 1, 0), 65536, 65536, 32));
    }

    public function testNativeDctUsesPdfDefaultInsteadOfRgbIdentifierHeuristics(): void
    {
        try {
            NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $decoder = new GhostscriptDecoder();
        $reference = file_get_contents(__DIR__ . '/Fixtures/rgb.jpg');
        $renamed = file_get_contents(__DIR__ . '/Fixtures/rgb-component-identifiers.jpg');
        $request = static fn ($bytes, $transform = null) => new CodecRequest('DCTDecode', $bytes, 65536, 65536, 32, colorTransform: $transform);
        $rgb = $decoder->decode($request($reference))->components;
        $actual = $decoder->decode($request($renamed))->components;
        self::assertEquals($rgb, $actual);
        $raw = $decoder->decode($request($renamed, 0))->components;
        self::assertNotEquals($raw, $rgb);
        $adobe = "\xff\xee" . pack('n', 14) . 'Adobe' . pack('nnnC', 100, 0, 0, 0);
        $marked = substr($renamed, 0, 2) . $adobe . substr($renamed, 2);
        self::assertEquals($raw, $decoder->decode($request($marked, 1))->components);
    }

    public function testApplicationBytesAfterTheAdobeTransformKeepItsNativeMeaning(): void
    {
        [$extended, $standard, $unmarked] = $this->adobeVariants();
        $request = static fn (string $bytes, ?int $transform = null) => new CodecRequest('DCTDecode', $bytes, 65536, 65536, 32, colorTransform: $transform);
        $header = new JpegHeader();
        // The opposite request parameter proves that the extended segment, not a default, selects the transform.
        foreach ([null, 0, 1] as $parameter) {
            foreach ([$extended, $standard] as $bytes) {
                $description = $header->read($request($bytes, $parameter));
                self::assertSame([17, 13, 3, 0, 'Unknown'], [$description->width, $description->height, $description->components, $description->colorTransform, $description->color->space]);
            }
        }
        self::assertSame([1, 'RGB'], [$header->read($request($unmarked))->colorTransform, $header->read($request($unmarked))->color->space]);
        $offset = (int) strpos($extended, 'Adobe');
        $segment = static fn (string $body) => "\xff\xee" . pack('n', strlen($body) + 2) . $body;
        $malformed = [
            'without its transform byte' => substr($unmarked, 0, 2) . $segment(substr($extended, $offset, 11)) . substr($unmarked, 2),
            'conflicting' => substr($extended, 0, 2) . $segment('Adobe' . pack('nnnC', 100, 0, 0, 1) . 'extension') . substr($extended, 2),
        ];
        foreach ($malformed as $name => $bytes) {
            try {
                $header->read($request($bytes));
                self::fail('An Adobe segment ' . $name . ' must remain malformed.');
            } catch (ParseException $error) {
                self::assertSame('Invalid or conflicting JPEG Adobe transform.', $error->getMessage());
            }
        }
    }

    public function testBothEnginesHonourAnExtendedAdobeSegment(): void
    {
        [$extended, $standard, $unmarked] = $this->adobeVariants();
        $request = static fn (string $bytes) => new CodecRequest('DCTDecode', $bytes, 65536, 65536, 32, colorTransform: 1);
        $engines = [];
        if (class_exists(\PDFToolkit\Codecs\PhpDecoder::class)) {
            $engines['php'] = new PhpDecoder();
        }
        try {
            NativeTools::discover();
            $engines['ghostscript'] = new GhostscriptDecoder();
        } catch (CodecUnavailable) {
        }
        if ($engines === []) {
            self::markTestSkipped('Ghostscript with prlimit or the optional pdf-codecs package is required.');
        }
        foreach ($engines as $backend => $decoder) {
            $image = $decoder->decode($request($extended));
            self::assertSame([17, 13, 3, $backend, 'Unknown'], [$image->width, $image->height, count($image->components), $image->backend, $image->color->space]);
            self::assertEquals($decoder->decode($request($standard))->components, $image->components, $backend);
            self::assertNotEquals($decoder->decode($request($unmarked))->components, $image->components, $backend . ' must not fall back to the YCbCr default.');
        }
    }

    public function testJbig2InspectionAccountsForItsSegmentIndexBeforeStartingNativeCode(): void
    {
        $globals = '';
        for ($i = 1; $i <= 9000; ++$i) {
            $globals .= pack('NCCCN', $i, 52, 0, 0, 4) . pack('N', 0);
        }
        $page = pack('NCCCN', 9001, 48, 0, 1, 19) . pack('NNNNCn', 8, 1, 0, 0, 0, 0);
        $request = new CodecRequest(
            'JBIG2Decode',
            $page,
            1048576,
            1048576,
            32,
            new ImageLimits(maxMemoryBytes: 1048576),
            globals: $globals
        );
        $this->expectException(CodecLimit::class);
        $this->expectExceptionMessage('inspection state');
        (new Jbig2Header())->read($request);
    }

    public function testNativeInspectionChargesEncodedBytesAndNotOnlyImagePixels(): void
    {
        $bytes = file_get_contents(__DIR__ . '/Fixtures/rgb.jpg');
        $request = new CodecRequest('DCTDecode', $bytes, 65536, 65536, 32, new ImageLimits(maxWork: 100));
        $this->expectException(CodecLimit::class);
        $this->expectExceptionMessage('inspection and plane work');
        (new \PDF\Reading\ImageCodecs\JpegHeader())->read($request);
    }

    public function testJpxBoxInspectionAndPlaneWorkShareOneBudget(): void
    {
        $bytes = file_get_contents(__DIR__ . '/Fixtures/precision-1-signed-0.jp2');
        // Enough for either input inspection or output pixels in isolation,
        // but not for their cumulative cost.
        $request = new CodecRequest('JPXDecode', $bytes, 65536, 65536, 32, new ImageLimits(maxWork: 1200));
        $this->expectException(CodecLimit::class);
        (new JpxHeader())->read($request);
    }

    public function testNativeMemoryLimitDuringLibraryLoadingIsNotAMissingCapability(): void
    {
        try {
            $tools = NativeTools::discover();
        } catch (CodecUnavailable) {
            self::markTestSkipped('Ghostscript and prlimit required.');
        }
        $request = new CodecRequest('DCTDecode', '', 1024, 1024, 8, new ImageLimits(nativeMemoryBytes: 1048576));
        $this->expectException(CodecLimit::class);
        (new NativeProcess($tools))->run('quit', '', $request, 1024);
    }

    /**
     * The committed file, the same image with the twelve defined APP14 bytes only, and without any APP14 segment.
     *
     * @return array{string, string, string}
     */
    private function adobeVariants(): array
    {
        $extended = (string) file_get_contents(__DIR__ . '/Fixtures/rgb-adobe-extended.jpg');
        $offset = (int) strpos($extended, 'Adobe');
        self::assertSame("\xff\xee\x00\x26", substr($extended, $offset - 4, 4), 'The fixture carries 24 application bytes after the transform.');
        $before = substr($extended, 0, $offset - 4);
        $after = substr($extended, $offset + 36);
        return [$extended, $before . "\xff\xee\x00\x0e" . substr($extended, $offset, 12) . $after, $before . $after];
    }

    /**
     * Revision and PostScript filters of the installed Ghostscript. The filters are enumerated, not probed through
     * the decoder's resourcestatus guard, so a faulty guard cannot also choose what these tests expect.
     *
     * @return array{revision: int, filters: list<string>}
     */
    private function installedNative(NativeTools $tools): array
    {
        $program = 'revision = (*) { = } 128 string /Filter resourceforall quit';
        $lines = explode("\n", trim((new NativeProcess($tools))->run($program, '', new CodecRequest('DCTDecode', '', 1024, 1024, 8), 65536)));
        $revision = array_shift($lines);
        self::assertMatchesRegularExpression('/^[0-9]+$/', $revision);
        self::assertContains('DCTDecode', $lines, 'The enumeration must list the standard PostScript filters.');
        return ['revision' => (int) $revision, 'filters' => $lines];
    }

    private function request(array $case): CodecRequest
    {
        return new CodecRequest(
            $case['filter'],
            file_get_contents(__DIR__ . '/Fixtures/' . $case['file']),
            67108864,
            67108864,
            64,
            globals: isset($case['globals']) ? file_get_contents(__DIR__ . '/Fixtures/' . $case['globals']) : null
        );
    }

    private function phpAvailable(): void
    {
        if (!class_exists(\PDFToolkit\Codecs\PhpDecoder::class)) {
            self::markTestSkipped('Install the optional pdf-codecs package to qualify the PHP backend.');
        }
    }
}
