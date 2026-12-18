<?php

require_once __DIR__ . '/../lib/smsapi.inc.php';

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class smsFactoryTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @dataProvider accountConfigurations
     */
    public function test_optional_ovh_account($config, $expected): void
    {
        $config += [
            'ovh_appkey' => 'appkey',
            'ovh_appsecret' => 'secret',
            'ovh_consumerkey' => 'consumerkey',
            'ovh_smssender' => 'sender',
        ];

        $instance = createSMSInstance('lib/smsovh/smsapi-ovh.inc.php', $config);
        $property = new ReflectionProperty($instance, 'ovh_account');
        $property->setAccessible(true);

        $this->assertSame($expected, $property->getValue($instance));
    }

    public function accountConfigurations(): array
    {
        return [
            [[], null],
            [['ovh_account' => null], null],
            [['ovh_account' => 'configured-account'], 'configured-account'],
        ];
    }
}
