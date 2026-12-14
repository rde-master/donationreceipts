<?php

declare(strict_types=1);

namespace OCA\DonationReceipts\Tests\Unit\Mcp;

use OCA\DonationReceipts\Db\LetterTemplate;
use OCA\DonationReceipts\Db\Sponsor;
use OCA\DonationReceipts\Db\SponsorMapper;
use OCA\DonationReceipts\Exception\ValidationException;
use OCA\DonationReceipts\Mcp\McpToolException;
use OCA\DonationReceipts\Mcp\McpTools;
use OCA\DonationReceipts\Service\CampaignService;
use OCA\DonationReceipts\Service\DonorService;
use OCA\DonationReceipts\Service\InquiryService;
use OCA\DonationReceipts\Service\LetterTemplateService;
use OCA\DonationReceipts\Service\ReceiptService;
use OCA\DonationReceipts\Service\ReplyService;
use OCA\DonationReceipts\Service\SponsorService;
use OCA\DonationReceipts\Service\StatsService;
use OCP\IDateTimeZone;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class McpToolsTest extends TestCase {
    private SponsorService&MockObject $sponsors;
    private SponsorMapper&MockObject $sponsorMapper;
    private InquiryService&MockObject $inquiries;
    private LetterTemplateService&MockObject $letterTemplates;
    private McpTools $tools;

    protected function setUp(): void {
        $this->sponsors = $this->createMock(SponsorService::class);
        $this->sponsorMapper = $this->createMock(SponsorMapper::class);
        $this->inquiries = $this->createMock(InquiryService::class);
        $this->letterTemplates = $this->createMock(LetterTemplateService::class);
        $timeZone = $this->createMock(IDateTimeZone::class);
        $timeZone->method('getTimeZone')->willReturn(new \DateTimeZone('Europe/Berlin'));
        $this->tools = new McpTools($this->createMock(CampaignService::class), $this->inquiries, $this->sponsors, $this->sponsorMapper,
            $this->createMock(ReplyService::class), $this->createMock(DonorService::class), $this->createMock(ReceiptService::class),
            $this->createMock(StatsService::class), $this->letterTemplates, $timeZone, $this->createMock(LoggerInterface::class));
    }

    private static function sponsor(int $id, string $name, string $email): Sponsor {
        $s = new Sponsor();
        $s->setId($id);
        $s->setName($name);
        $s->setEmail($email);
        return $s;
    }

    public function testOnlyCreateSponsorWrites(): void {
        $writing = array_filter($this->tools->definitions(), static fn (array $t) => !$t['annotations']['readOnlyHint']);
        $this->assertSame(['create_letter_template', 'create_sponsor'], array_values(array_column($writing, 'name')));
        foreach ($this->tools->definitions() as $tool) {
            $this->assertTrue($this->tools->has($tool['name']), $tool['name'] . ' has an implementation');
        }
        $this->assertFalse($this->tools->has('definitions'));
    }

    public function testCreateSponsor(): void {
        $this->sponsorMapper->method('findByEmail')->willReturn([]);
        $this->sponsors->expects($this->once())->method('create')
            ->with($this->callback(static fn (array $d) => $d['name'] === 'Autohaus Muster' && $d['email'] === 'info@muster.example'
                && $d['contact'] === 'Peter Muster' && $d['noContact'] === false), 'kasse')
            ->willReturnCallback(fn () => self::sponsor(12, 'Autohaus Muster', 'info@muster.example'));

        $result = $this->tools->call('create_sponsor', ['name' => ' Autohaus Muster ', 'email' => 'info@muster.example', 'contact' => 'Peter Muster'], 'kasse');

        $this->assertTrue($result['created']);
        $this->assertSame(12, $result['id']);
    }

    public function testCreateSponsorRefusesKnownEmail(): void {
        $this->sponsorMapper->method('findByEmail')->willReturn([self::sponsor(3, 'Bäckerei Korn', 'info@korn.example')]);
        $this->sponsors->expects($this->never())->method('create');
        $this->expectException(McpToolException::class);
        $this->expectExceptionMessage('ID 3');
        $this->tools->call('create_sponsor', ['name' => 'Korn', 'email' => 'INFO@korn.example'], 'kasse');
    }

    public function testValidationErrorBecomesToolError(): void {
        $this->sponsorMapper->method('findByEmail')->willReturn([]);
        $this->sponsors->method('create')->willThrowException(new ValidationException('Bitte eine gültige E-Mail-Adresse angeben'));
        $this->expectException(McpToolException::class);
        $this->expectExceptionMessage('gültige E-Mail');
        $this->tools->call('create_sponsor', ['name' => 'X', 'email' => 'kaputt'], 'kasse');
    }

    public function testMissingAndWrongArguments(): void {
        try {
            $this->tools->call('create_sponsor', ['email' => 'a@b.example'], 'kasse');
            $this->fail('missing name');
        } catch (McpToolException $e) {
            $this->assertStringContainsString('name', $e->getMessage());
        }
        $this->expectException(McpToolException::class);
        $this->tools->call('search_sponsors', ['state' => 'quatsch'], 'kasse');
    }

    public function testSearchSponsorsWithLastAnswerAndLimit(): void {
        $this->sponsors->method('search')->with('ko')->willReturn([self::sponsor(1, 'Korn', 'a@x.example'), self::sponsor(2, 'Kohl', 'b@x.example')]);
        $this->inquiries->method('sponsorHistory')->willReturn([1 => [
            'asked' => 2, 'donations' => 1, 'donatedCents' => 25000,
            'last' => ['campaignId' => 3, 'campaignName' => 'Sommerfest', 'state' => 'declined', 'at' => 1_800_000_000, 'amountCents' => null, 'note' => ''],
        ]]);

        $result = $this->tools->call('search_sponsors', ['query' => 'ko', 'limit' => 1], 'kasse');

        $this->assertSame(2, $result['total']);
        $this->assertTrue($result['truncated']);
        $this->assertSame('Diesmal nicht', $result['sponsors'][0]['lastAnswer']['stateLabel']);
        $this->assertSame(250.0, $result['sponsors'][0]['donatedEuro']);

        $declined = $this->tools->call('search_sponsors', ['query' => 'ko', 'state' => 'not_contacted'], 'kasse');
        $this->assertSame('Kohl', $declined['sponsors'][0]['name']);
    }

    private static function template(int $id, string $name, string $body): LetterTemplate {
        $t = new LetterTemplate();
        $t->setId($id);
        $t->setName($name);
        $t->setSubject('Ihre Unterstützung für {aktion}');
        $t->setBody($body);
        return $t;
    }

    public function testCreateLetterTemplateFromPlainText(): void {
        $this->letterTemplates->method('list')->willReturn([self::template(1, 'Anfrage Sommerfest', '<p>x</p>')]);
        $this->letterTemplates->expects($this->once())->method('create')
            ->with('Anfrage Weihnachtsmarkt', 'Ihre Unterstützung für {aktion}', '<p>{anrede},</p><p>Zeile 1<br>Zeile 2 {link}</p>')
            ->willReturnCallback(static fn (string $n, string $s, string $b) => self::template(5, $n, $b));

        $result = $this->tools->call('create_letter_template', [
            'name' => 'Anfrage Weihnachtsmarkt',
            'subject' => 'Ihre Unterstützung für {aktion}',
            'body' => "{anrede},\n\nZeile 1\nZeile 2 {link}",
        ], 'kasse');

        $this->assertTrue($result['created']);
        $this->assertSame(5, $result['id']);
        $this->assertNull($result['warning']);
    }

    public function testCreateLetterTemplateWarnsWithoutLink(): void {
        $this->letterTemplates->method('list')->willReturn([]);
        $this->letterTemplates->method('create')->willReturnCallback(static fn (string $n, string $s, string $b) => self::template(6, $n, $b));
        $result = $this->tools->call('create_letter_template', ['name' => 'Ohne Link', 'subject' => 'S', 'body' => 'Hallo'], 'kasse');
        $this->assertStringContainsString('{link}', $result['warning']);
    }

    public function testCreateLetterTemplateRefusesSameName(): void {
        $this->letterTemplates->method('list')->willReturn([self::template(1, 'Anfrage Sommerfest', '<p>x</p>')]);
        $this->letterTemplates->expects($this->never())->method('create');
        $this->expectException(McpToolException::class);
        $this->expectExceptionMessage('ID 1');
        $this->tools->call('create_letter_template', ['name' => ' anfrage sommerfest ', 'subject' => 'S', 'body' => '{link}'], 'kasse');
    }

    public function testListLetterTemplatesAsText(): void {
        $this->letterTemplates->method('list')->willReturn([self::template(1, 'Anfrage', '<p>Hallo <strong>Welt</strong></p><p>{link}</p>')]);
        $result = $this->tools->call('list_letter_templates', [], 'kasse');
        $this->assertSame('Anfrage', $result['templates'][0]['name']);
        $this->assertStringContainsString('Hallo Welt', $result['templates'][0]['body']);
        $this->assertArrayHasKey('link', $result['placeholders']);
    }
}
