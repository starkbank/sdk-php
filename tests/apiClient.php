<?php

namespace Test\ApiClient;

use \Exception;
use StarkBank\ApiClient;
use StarkBank\Balance;
use StarkBank\Key;
use StarkBank\Settings;


class TestApiClient
{
    public function accessId()
    {
        $apiClient = self::offlineApiClient();
        if ($apiClient->accessId() !== "api-client/5656565656565656") {
            throw new Exception("failed");
        }
    }

    public function accessIdWithWorkspace()
    {
        $apiClient = self::offlineApiClient("4848484848484848");
        if ($apiClient->accessId() !== "api-client/5656565656565656/workspace/4848484848484848") {
            throw new Exception("failed");
        }
    }

    public function replace()
    {
        $apiClient = self::offlineApiClient("4848484848484848");
        $replaced = ApiClient::replace($apiClient, "1212121212121212");

        if (!($replaced instanceof \StarkCore\ApiClient)) {
            throw new Exception("failed");
        }
        if ($replaced->accessId() !== "api-client/5656565656565656/workspace/1212121212121212") {
            throw new Exception("failed");
        }
        if ($apiClient->accessId() !== "api-client/5656565656565656/workspace/4848484848484848") {
            throw new Exception("failed");
        }
    }

    public function user()
    {
        $apiClient = self::offlineApiClient();
        if (Settings::getUser($apiClient) !== $apiClient) {
            throw new Exception("failed");
        }
    }

    public function defaultUser()
    {
        $apiClient = self::offlineApiClient();
        $previousUser = Settings::getUser();
        try {
            Settings::setUser($apiClient);
            if (Settings::getUser() !== $apiClient) {
                throw new Exception("failed");
            }
        } finally {
            Settings::setUser($previousUser);
        }
    }

    public function getBalance()
    {
        $balance = Balance::get(self::exampleApiClient());
        if (!is_int($balance->amount)) {
            throw new Exception("failed");
        }
    }

    private static function offlineApiClient($workspaceId = null)
    {
        list($privateKey, $publicKey) = Key::create();

        return new ApiClient([
            "environment" => "sandbox",
            "id" => "5656565656565656",
            "privateKey" => $privateKey,
            "workspaceId" => $workspaceId
        ]);
    }

    private static function exampleApiClient()
    {
        $apiClientId = $_SERVER["SANDBOX_API_CLIENT_ID"];
        $privateKey = $_SERVER["SANDBOX_API_CLIENT_PRIVATE_KEY"];

        return new ApiClient([
            "environment" => "sandbox",
            "id" => $apiClientId,
            "privateKey" => $privateKey
        ]);
    }
}

echo "\n\nApiClient:";

$test = new TestApiClient();

echo "\n\t- access id";
$test->accessId();
echo " - OK";

echo "\n\t- access id with workspace";
$test->accessIdWithWorkspace();
echo " - OK";

echo "\n\t- replace";
$test->replace();
echo " - OK";

echo "\n\t- user";
$test->user();
echo " - OK";

echo "\n\t- default user";
$test->defaultUser();
echo " - OK";

echo "\n\t- get balance";
if (empty($_SERVER["SANDBOX_API_CLIENT_ID"]) || empty($_SERVER["SANDBOX_API_CLIENT_PRIVATE_KEY"])) {
    echo " - SKIPPED: missing SANDBOX_API_CLIENT_ID or SANDBOX_API_CLIENT_PRIVATE_KEY";
    # Ends only this file: test.php goes on to the next include
    return;
}
$test->getBalance();
echo " - OK";
