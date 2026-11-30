<?php

namespace Test\FixedInvestmentLog;
use \Exception;
use \DateTime;
use StarkBank\FixedInvestment;
use StarkBank\FixedInvestment\Log;
use StarkCore\Error\InputErrors;
use Test\Utils\FixedInvestmentFixture;

require_once(__DIR__ . "/utils/fixedInvestment.php");


class TestFixedInvestmentLog
{
    public function queryByInvestmentIds()
    {
        $investmentIds = [];
        foreach (Log::query(["limit" => 10]) as $log) {
            $investmentIds[$log->investment->id] = true;
        }
        if (count($investmentIds) == 0) {
            throw new Exception("failed");
        }

        $count = 0;
        foreach (Log::query(["limit" => 50, "investmentIds" => array_keys($investmentIds)]) as $log) {
            if (!($log instanceof Log) or !($log->investment instanceof FixedInvestment)) {
                throw new Exception("failed");
            }
            if (!isset($investmentIds[$log->investment->id]) or !($log->created instanceof DateTime)) {
                throw new Exception("failed");
            }
            $count++;
        }
        if ($count == 0) {
            throw new Exception("failed");
        }
    }

    public function withdrawnAmounts()
    {
        foreach (Log::query(["limit" => 100]) as $log) {
            if ($log->type != "withdrawn") {
                continue;
            }
            $taxes = array_sum(array_column($log->taxes ?? [], "amount"));
            if (is_null($log->transactionId)) {
                throw new Exception("failed");
            }
            if ($log->transactionAmount != $log->withdrawnInvestedAmount + $log->yieldAmount - $taxes) {
                throw new Exception("failed");
            }
            return true;
        }
        return false;
    }

    public function getPage()
    {
        $ids = [];
        $cursor = null;
        for ($i = 0; $i < 2; $i++) {
            list($page, $cursor) = Log::page(["limit" => 2, "cursor" => $cursor]);
            foreach ($page as $log) {
                if (in_array($log->id, $ids)) {
                    throw new Exception("failed");
                }
                array_push($ids, $log->id);
            }
            if ($cursor == null) {
                break;
            }
        }
        if (count($ids) == 0) {
            throw new Exception("failed");
        }
    }

    public function get()
    {
        $count = 0;
        foreach (Log::query(["limit" => 1]) as $listed) {
            $log = Log::get($listed->id);
            if ($log->id != $listed->id or !($log->investment instanceof FixedInvestment)) {
                throw new Exception("failed");
            }
            $count++;
        }
        if ($count == 0) {
            throw new Exception("failed");
        }
    }

    public function getInvalidId()
    {
        try {
            Log::get("123");
        } catch (InputErrors $e) {
            return;
        }
        throw new Exception("failed");
    }
}

echo "\n\nFixedInvestmentLog:";

$test = new TestFixedInvestmentLog();

echo "\n\t- query by investmentIds";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->queryByInvestmentIds();
});
echo " - OK";

echo "\n\t- withdrawn amounts";
if (FixedInvestmentFixture::retryRead(function () use ($test) {
    return $test->withdrawnAmounts();
})) {
    echo " - OK";
} else {
    echo " - SKIPPED (no withdrawn log in the last 100 logs)";
}

echo "\n\t- get page";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->getPage();
});
echo " - OK";

echo "\n\t- get";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->get();
});
echo " - OK";

echo "\n\t- get invalid id";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->getInvalidId();
});
echo " - OK";
