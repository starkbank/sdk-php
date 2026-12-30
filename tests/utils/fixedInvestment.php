<?php

namespace Test\Utils;
use \Exception;
use StarkBank\FixedInvestment;
use StarkBank\FixedInvestment\Log;
use StarkCore\Error\UnknownError;


class FixedInvestmentFixture
{
    const maxPolls = 24;
    const pollSeconds = 5;
    const maxReadAttempts = 3;

    public static function generateExampleFixedInvestments($n = 1, $amount = 100000)
    {
        $investments = [];
        foreach (range(1, $n) as $index) {
            $investments[] = new FixedInvestment([
                "amount" => $amount,
                "type" => "deposit",
                "tags" => ["php-sdk", "test"]
            ]);
        }
        return $investments;
    }

    public static function createActiveInvestment($amount)
    {
        $investment = FixedInvestment::create(self::generateExampleFixedInvestments(1, $amount))[0];
        return self::waitForStatus($investment->id, "active");
    }

    public static function withdrawAll($id)
    {
        // a processing investment cannot be withdrawn, so the withdrawal waits for it to become active first
        self::waitForStatus($id, "active");
        self::waitForWithdrawals($id);
        FixedInvestment::patch([["id" => $id, "amount" => 0]]);
    }

    public static function waitForWithdrawals($id)
    {
        // a withdrawal keeps the investment "active" while it is processed, and the API rejects a new withdrawal
        // with invalidRequest until it ends, so a pending one is a "withdrawing" log not yet matched by a "withdrawn"
        for ($poll = 0; $poll < self::maxPolls; $poll++) {
            list($reached, $pending) = self::attempt(function () use ($id) {
                return self::pendingWithdrawals($id);
            });
            if ($reached && $pending <= 0) {
                return;
            }
            sleep(self::pollSeconds);
        }
        throw new Exception("investment " . $id . " still had a pending withdrawal after " . self::maxPolls . " polls");
    }

    public static function waitForStatus($id, $status)
    {
        // investments change status asynchronously, ~25s in sandbox for both "active" and "voided"; the limit counts
        // polls instead of wall-clock time so that one stalled connection does not use up the whole wait
        for ($poll = 0; $poll < self::maxPolls; $poll++) {
            list($reached, $investment) = self::attempt(function () use ($id) {
                return FixedInvestment::get($id);
            });
            if ($reached && $investment->status == $status) {
                return $investment;
            }
            sleep(self::pollSeconds);
        }
        throw new Exception("investment " . $id . " did not reach " . $status . " in " . self::maxPolls . " polls");
    }

    public static function retryRead($read)
    {
        // read-only tests have no side effects, so a connection that never opened only means running them again;
        // tests that create or patch are never passed here, since repeating them could duplicate a write
        for ($attempt = 1; $attempt < self::maxReadAttempts; $attempt++) {
            list($reached, $result) = self::attempt($read);
            if ($reached) {
                return $result;
            }
        }
        return $read();
    }

    private static function pendingWithdrawals($id)
    {
        $pending = 0;
        foreach (Log::query(["investmentIds" => [$id]]) as $log) {
            if ($log->type == "withdrawing") {
                $pending++;
            }
            if ($log->type == "withdrawn") {
                $pending--;
            }
        }
        return $pending;
    }

    private static function attempt($call)
    {
        // sandbox connections sometimes never open (about 1 in 10 from PHP). The core sets no client timeout, so
        // file_get_contents gives up when default_socket_timeout expires and the core raises an UnknownError with an
        // empty body; the only trace of the cause is the PHP warning ("Operation timed out"), so it is captured here
        $warnings = "";
        set_error_handler(function ($severity, $message) use (&$warnings) {
            if (stripos($message, "timed out") === false) {
                return false;
            }
            $warnings .= $message . "\n";
            return true;
        });
        try {
            return [true, $call()];
        } catch (UnknownError $exception) {
            if (stripos($warnings, "timed out") === false) {
                throw new Exception($exception->getMessage() . " " . $warnings, 0, $exception);
            }
            echo "\n\t\tsandbox unreachable, retrying";
            return [false, null];
        } finally {
            restore_error_handler();
        }
    }
}
