<?php

namespace Tests\Tools;

use App\Tools\Developer\ApiRateLimitCalculatorTool;
use App\Tools\Developer\CronTesterTool;
use App\Tools\Developer\CsvGeneratorTool;
use App\Tools\Developer\EnvLinterTool;
use App\Tools\Developer\GitCommandGeneratorTool;
use App\Tools\Developer\JsonFormatterTool;
use App\Tools\Developer\JwtDebuggerTool;
use App\Tools\Developer\MockDataGeneratorTool;
use App\Tools\Developer\RegexTesterTool;
use App\Tools\Developer\RestApiBuilderTool;
use App\Tools\Developer\SqlFormatterTool;
use App\Tools\Developer\WebhookInspectorTool;
use App\Tools\Developer\YamlValidatorTool;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase2DeveloperToolsTest extends TestCase
{
    public function test_json_formatter_and_csv_generator(): void
    {
        $json = new JsonFormatterTool;
        $ok = $json->safeRun(['json_input' => '{"b":2,"a":1}', 'mode' => 'minify', 'sort_keys' => true]);
        $this->assertSame('{"a":1,"b":2}', $ok['data']['formatted_json']);

        $bad = $json->safeRun(['json_input' => '{invalid', 'mode' => 'pretty_2']);
        $this->assertFalse($bad['data']['valid']);

        $csv = new CsvGeneratorTool;
        $csvRes = $csv->safeRun([
            'json_array' => '[{"name":"Ada","lang":"Math"}]',
            'delimiter' => ',',
            'include_header' => true,
        ]);
        $this->assertTrue($csvRes['data']['valid']);
        $this->assertStringContainsString("name,lang\nAda,Math", $csvRes['data']['csv']);
    }

    public function test_mock_data_generator_formats_and_fair_use_row_limit(): void
    {
        $mock = new MockDataGeneratorTool;
        $sql = $mock->safeRun([
            'table_name' => 'orders',
            'rows' => 5,
            'output_format' => 'sql',
            'fields' => "id:int\nemail:email",
        ]);
        $this->assertSame(5, $sql['data']['row_count']);
        $this->assertStringContainsString('INSERT INTO `orders`', $sql['data']['output']);

        $this->expectException(ValidationException::class);
        $mock->safeRun([
            'table_name' => 'orders',
            'rows' => 1000, // exceeds guest default max 500
            'output_format' => 'json',
            'fields' => 'id:int',
        ]);
    }

    public function test_webhook_inspector_hmac_and_env_linter(): void
    {
        $payload = '{"event":"paid"}';
        $secret = 'whsec_demo';
        $sig = hash_hmac('sha256', $payload, $secret);

        $webhook = new WebhookInspectorTool;
        $res = $webhook->safeRun([
            'payload' => $payload,
            'algorithm' => 'sha256',
            'secret' => $secret,
            'provided_signature' => 'sha256='.$sig,
        ]);
        $this->assertTrue($res['data']['signature_verified']);

        $env = new EnvLinterTool;
        $envRes = $env->safeRun([
            'env_content' => "APP_NAME=My App\nDB_PASSWORD=topsecret\nDB_PASSWORD=dup",
            'generate_example' => true,
        ]);
        $this->assertGreaterThanOrEqual(2, $envRes['data']['error_count']);
        $this->assertStringContainsString('DB_PASSWORD=', $envRes['data']['example_template']);
        $this->assertStringNotContainsString('topsecret', $envRes['data']['example_template']);
    }

    public function test_cron_tester_and_jwt_debugger(): void
    {
        $cron = new CronTesterTool;
        $ok = $cron->safeRun(['expression' => '0 * * * *', 'timezone' => 'UTC', 'run_count' => 3]);
        $this->assertTrue($ok['data']['valid']);
        $this->assertCount(3, $ok['data']['runs']);

        $bad = $cron->safeRun(['expression' => 'not a cron', 'timezone' => 'UTC', 'run_count' => 3]);
        $this->assertFalse($bad['data']['valid']);

        // Valid HS256 JWT signed with secret 'secret'
        $h = rtrim(strtr(base64_encode('{"alg":"HS256","typ":"JWT"}'), '+/', '-_'), '=');
        $p = rtrim(strtr(base64_encode('{"sub":"42"}'), '+/', '-_'), '=');
        $s = rtrim(strtr(base64_encode(hash_hmac('sha256', "{$h}.{$p}", 'my-secret', true)), '+/', '-_'), '=');
        $jwt = new JwtDebuggerTool;

        $verified = $jwt->safeRun(['token' => "{$h}.{$p}.{$s}", 'hmac_secret' => 'my-secret']);
        $this->assertSame('Cryptographically Verified', $verified['data']['signature_status']);

        $decodedOnly = $jwt->safeRun(['token' => "{$h}.{$p}.{$s}", 'hmac_secret' => '']);
        $this->assertSame('Decoded Only (Signature Not Verified)', $decodedOnly['data']['signature_status']);
    }

    public function test_regex_rest_sql_yaml_git_and_rate_limit_tools(): void
    {
        $regex = new RegexTesterTool;
        $rx = $regex->safeRun(['pattern' => '\bTF-(\d+)\b', 'flags' => '', 'test_text' => 'Issues TF-10 and TF-20']);
        $this->assertSame(2, $rx['data']['match_count']);

        $rest = new RestApiBuilderTool;
        $api = $rest->safeRun(['method' => 'POST', 'url' => 'https://api.example.com/v1/test', 'body_json' => '{"ok":true}']);
        $this->assertStringContainsString('curl -X POST', $api['data']['curl']);

        $sql = new SqlFormatterTool;
        $sqlRes = $sql->safeRun(['sql' => 'delete from users', 'mode' => 'format']);
        $this->assertNotEmpty($sqlRes['data']['warnings']);

        $yaml = new YamlValidatorTool;
        $yRes = $yaml->safeRun(['format' => 'yaml', 'content' => "name: ToolForge\nfree: true"]);
        $this->assertTrue($yRes['data']['valid']);
        $this->assertStringContainsString('"free": true', $yRes['data']['json_output']);

        $yBad = $yaml->safeRun(['format' => 'yaml', 'content' => "\tbad: indent"]);
        $this->assertFalse($yBad['data']['valid']);

        $git = new GitCommandGeneratorTool;
        $gRes = $git->safeRun(['task' => 'create_switch_branch', 'argument' => 'feat/test']);
        $this->assertSame('git switch -c feat/test', $gRes['data']['command']);

        $rate = new ApiRateLimitCalculatorTool;
        $rRes = $rate->safeRun(['monthly_requests' => 2592000, 'peak_multiplier' => 2, 'avg_latency_ms' => 500, 'burst_window_seconds' => 10]);
        // 2,592,000 / (30 * 86400) = 1.0 sustained RPS -> 2.0 peak RPS -> 1.0 concurrent worker
        $this->assertEqualsWithDelta(1.0, $rRes['data']['sustained_rps'], 0.01);
        $this->assertEqualsWithDelta(2.0, $rRes['data']['peak_rps'], 0.01);
        $this->assertEqualsWithDelta(1.0, $rRes['data']['concurrent_workers'], 0.01);
    }
}
