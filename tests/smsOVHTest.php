<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../lib/smsovh/smsapi-ovh.inc.php';

final class smsOVHTest extends \Mockery\Adapter\Phpunit\MockeryTestCase
{
    public function test_send_sms_by_api_ovh(): void
    {

        $ovh_appkey      = "appkey";
        $ovh_appsecret   = "secret";
        $ovh_consumerkey = "consumerkey";
        $ovh_smssender   = "sender";

        $mobile = "0123456789";
        $message = "my message";

        $mockApi = Mockery::mock('overload:\Ovh\Api');

        $mockApi->shouldreceive('get')
                ->with('/sms')
                ->once()
                ->andReturn(["account1", "account2"]);

        $mockApi->shouldreceive('post')
                ->with('/sms/account1/jobs', Mockery::on(function ($p) use ($message, $ovh_smssender) {
                    return $p['message'] === $message
                        && $p['sender'] === $ovh_smssender
                        && $p['receivers'] === ["+33123456789"]
                        && $p['noStopClause'] === true;
                }))
                ->andReturn(0);

        $smsInstance = new smsapi\smsOVH($ovh_appkey,
                                         $ovh_appsecret,
                                         $ovh_consumerkey,
                                         $ovh_smssender);

        $res = $smsInstance->send_sms_by_api($mobile, $message);

        $this->assertEquals(0, $res, "Wrong return code by ovh send_sms_by_api function");
    }

    public function test_send_sms_by_api_with_configured_account(): void
    {
        $mockApi = Mockery::mock('overload:\Ovh\Api');
        $mockApi->shouldreceive('get')->with('/sms')->never();
        $mockApi->shouldreceive('get')
                ->with('/sms/configured-account/senders')
                ->once()
                ->andReturn(["sender"]);
        $mockApi->shouldreceive('post')
                ->with('/sms/configured-account/jobs', Mockery::on(function ($p) {
                    return $p['sender'] === 'sender'
                        && $p['receivers'] === ['+33123456789'];
                }))
                ->once()
                ->andReturn(1);

        $smsInstance = new smsapi\smsOVH("appkey", "secret", "consumerkey", null, "configured-account");

        $this->assertEquals(1, $smsInstance->send_sms_by_api("0123456789", "my message"));
    }
}
