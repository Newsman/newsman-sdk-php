<?php

declare(strict_types=1);

namespace Newsman\Sdk\Tests\Unit;

use Newsman\Sdk\Exception as E;
use Newsman\Sdk\Remarketing\TrackingScript;
use Newsman\Sdk\Tests\TestCase;

final class TrackingScriptTest extends TestCase
{
    private const ID = '12345-1-000000000000000000000000-0cc175b9c0f1b6a831c399e269772661';

    /** @var string */
    private $harness = '';

    protected function tearDown(): void
    {
        if ('' !== $this->harness && is_file($this->harness)) {
            unlink($this->harness);
        }
    }

    private function evil(): string
    {
        return '</script><script>alert(1)</script>\'");//' . "\u{2028}";
    }

    private function script(): TrackingScript
    {
        $evil = $this->evil();

        return TrackingScript::fromSettings(['site_id' => '12345', 'list_id' => 1, 'form_id' => '000000000000000000000000', 'control_list_hash' => '0cc175b9c0f1b6a831c399e269772661'])
            ->nonce('abc"><x')->currency('RON')->config('no_tracking', 0)->identify($evil . '@x.ro', 'Jo<hn', $evil)
            ->viewProduct(['id' => 'S-003', 'name' => $evil, 'category' => 'Jackets', 'price' => '249'])
            ->track('good_luck', ['luck_level' => 10]);
    }

    public function testTheRemarketingIdJoinsTheSettings(): void
    {
        self::assertSame(self::ID, $this->script()->getRemarketingId());
    }

    public function testTheHtmlHoldsOneScriptTagWithTheEscapedNonce(): void
    {
        $html = $this->script()->render();

        self::assertSame(1, substr_count($html, '<script'));
        self::assertSame(1, substr_count($html, '</script>'));
        self::assertSame(0, strpos($html, '<script nonce="abc&quot;&gt;&lt;x">'));
    }

    public function testTheJavaScriptHasNoCharacterThatBreaksOutOfTheScript(): void
    {
        $js = $this->script()->renderJs();

        self::assertStringNotContainsString('<', $js);
        self::assertStringNotContainsString("'", $js);
        self::assertStringNotContainsString("\u{2028}", $js);
    }

    public function testTheJavaScriptSetsTheSiteIdAndRequiresTheEcommercePlugin(): void
    {
        $js = $this->script()->renderJs();

        self::assertStringContainsString('l.setAttribute("data-site-id", "' . self::ID . '")', $js);
        self::assertStringContainsString('_nzm.run("require", "ec");', $js);
    }

    public function testTheJavaScriptSetsTheCurrencyAndTheProductAction(): void
    {
        $js = $this->script()->renderJs();

        self::assertStringContainsString('_nzm.run("set", "currencyCode", "RON");', $js);
        self::assertStringContainsString('_nzm.run("ec:setAction", "detail");', $js);
    }

    public function testTheJavaScriptHasTheCustomEventAndTheConfig(): void
    {
        $js = $this->script()->renderJs();

        self::assertStringContainsString('_nzm.track("good_luck", {"luck_level":10});', $js);
        self::assertStringContainsString('_nzm_config["no_tracking"] = 0;', $js);
    }

    public function testThePageviewComesLast(): void
    {
        self::assertSame('_nzm.run("send", "pageview");', substr($this->script()->renderJs(), -29));
    }

    public function testTheEcommercePluginIsRequiredBeforeAProductIsAdded(): void
    {
        $js = $this->script()->renderJs();

        self::assertLessThan(strpos($js, 'ec:addProduct'), strpos($js, '"require", "ec"'));
    }

    public function testAddToCartSendsTheAddActionAndAnEvent(): void
    {
        $js = (new TrackingScript('1-2-3-4'))->withoutPageview()->addToCart(['id' => '035pp', 'name' => 'Trouser', 'price' => '44.11', 'quantity' => 1])->renderJs();

        self::assertStringContainsString('_nzm.run("ec:setAction", "add");', $js);
        self::assertStringContainsString('_nzm.run("send", "event", "UX", "click", "add to cart");', $js);
    }

    public function testWithoutPageviewAndCurrencyTheyAreNotRendered(): void
    {
        $js = (new TrackingScript('1-2-3-4'))->withoutPageview()->addToCart(['id' => '035pp', 'name' => 'Trouser', 'price' => '44.11', 'quantity' => 1])->renderJs();

        self::assertStringNotContainsString('pageview', $js);
        self::assertStringNotContainsString('currencyCode', $js);
    }

    public function testAPurchaseSendsTheOrderDetails(): void
    {
        $js = (new TrackingScript('1-2-3-4'))->purchase(['id' => '758', 'revenue' => '84.00', 'shipping' => '4.00'], [['id' => 'T-03', 'name' => 'Spencer', 'price' => '84.00', 'quantity' => '1']])->renderJs();

        self::assertStringContainsString('_nzm.run("ec:setAction", "purchase", {"id":"758","revenue":"84.00","shipping":"4.00"});', $js);
    }

    /**
     * @return array<string, array{0: callable}>
     */
    public static function invalidInputs(): array
    {
        return [
            'remarketing id with three parts' => [static function (): void {
                new TrackingScript('1-2-3');
            }],
            'remarketing id with a quote' => [static function (): void {
                new TrackingScript('1-2-3-4"');
            }],
            'settings without a list' => [static function (): void {
                TrackingScript::fromSettings(['site_id' => 1]);
            }],
            'product without an id' => [static function (): void {
                (new TrackingScript('1-2-3-4'))->viewProduct(['name' => 'x']);
            }],
            'purchase without an order id' => [static function (): void {
                (new TrackingScript('1-2-3-4'))->purchase(['revenue' => 1], [['id' => 1]]);
            }],
            'script host over http' => [static function (): void {
                (new TrackingScript('1-2-3-4'))->scriptHost('http://x.ro');
            }],
            'script host with code in the path' => [static function (): void {
                (new TrackingScript('1-2-3-4'))->scriptHost('https://x.ro/"+alert(1)+"');
            }],
            'config key with code' => [static function (): void {
                (new TrackingScript('1-2-3-4'))->config('a"]=1;//', 1);
            }],
        ];
    }

    /**
     * @dataProvider invalidInputs
     */
    public function testInvalidInputIsRefused(callable $build): void
    {
        $error = $this->thrownBy($build);

        self::assertInstanceOf(E\InvalidArgumentException::class, $error);
    }

    public function testTheScriptRunsInAJavaScriptEngineAndKeepsTheValues(): void
    {
        $node = trim((string) @shell_exec('command -v node 2>/dev/null'));
        if ('' === $node) {
            self::markTestSkipped('Node is not installed.');
        }
        $evil = $this->evil();
        $js = $this->script()->renderJs();
        $code = 'var vm=require("vm");var created=[];var page={document:{createElement:function(){var el={attrs:{},setAttribute:function(k,v){this.attrs[k]=v;}};created.push(el);return el;},getElementsByTagName:function(){return [{parentNode:{insertBefore:function(){}}}];}}};page.window=page;vm.createContext(page);vm.runInContext(' . json_encode($js) . ',page);console.log(JSON.stringify({queue:Array.prototype.slice.call(page._nzm),src:created[0].src,site:created[0].attrs["data-site-id"],config:page._nzm_config.no_tracking}));';
        $this->harness = sys_get_temp_dir() . '/newsman-tracking-test-' . getmypid() . '.js';
        file_put_contents($this->harness, $code);

        $out = json_decode((string) shell_exec(escapeshellarg($node) . ' ' . escapeshellarg($this->harness) . ' 2>&1'), true);

        self::assertIsArray($out);
        self::assertSame('https://t.newsmanapp.com/jt/t.js', $out['src']);
        self::assertSame(self::ID, $out['site']);
        self::assertSame(0, $out['config']);
        self::assertSame(['run', 'require', 'ec'], $out['queue'][0]);
        self::assertSame(['identify', ['email' => $evil . '@x.ro', 'first_name' => 'Jo<hn', 'last_name' => $evil]], $out['queue'][2]);
        self::assertSame($evil, $out['queue'][3][2]['name']);
        self::assertSame(['run', 'send', 'pageview'], end($out['queue']));
    }

    public function testABrokenCharacterInShopDataDoesNotStopThePage(): void
    {
        // A Latin-1 byte, as an old database may hold: not valid UTF-8.
        $html = (new TrackingScript('1-2-3-abc'))->viewProduct(['id' => 7, 'name' => "Caf\xE9 mug"])->render();

        // The replacement character, written as JSON writes it.
        self::assertStringContainsString('Caf' . chr(92) . 'ufffd mug', $html);
        self::assertStringContainsString('<script', $html);
    }
}
