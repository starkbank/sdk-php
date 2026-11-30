<?php

namespace Test\FixedInvestmentPosition;
use \Exception;
use \DateTime;
use StarkBank\FixedInvestment;
use StarkBank\FixedInvestment\Position;
use Test\Utils\FixedInvestmentFixture;

require_once(__DIR__ . "/utils/fixedInvestment.php");


class TestFixedInvestmentPosition
{
    public function position()
    {
        $position = FixedInvestment::position(new DateTime("-30 days"), new DateTime("now"));

        $this->assertPosition($position);
    }

    public function positionStringDates()
    {
        $position = FixedInvestment::position(date("Y-m-d", strtotime("-30 days")), date("Y-m-d"));

        $this->assertPosition($position);
    }

    private function assertPosition($position)
    {
        if (!($position instanceof Position)) {
            throw new Exception("failed");
        }
        $amounts = [
            $position->initialNominalAmount,
            $position->depositedAmount,
            $position->withdrawnAmount,
            $position->yieldAmount,
            $position->finalNominalAmount,
            $position->irPreview,
            $position->regressiveAndFeePreview,
        ];
        foreach ($amounts as $amount) {
            if (!is_int($amount)) {
                throw new Exception("failed");
            }
        }
    }
}

echo "\n\nFixedInvestmentPosition:";

$test = new TestFixedInvestmentPosition();

echo "\n\t- position";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->position();
});
echo " - OK";

echo "\n\t- position with string dates";
FixedInvestmentFixture::retryRead(function () use ($test) {
    $test->positionStringDates();
});
echo " - OK";
