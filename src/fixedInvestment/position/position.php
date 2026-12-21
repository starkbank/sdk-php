<?php

namespace StarkBank\FixedInvestment;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class Position extends SubResource
{

    public $initialNominalAmount;
    public $depositedAmount;
    public $withdrawnAmount;
    public $yieldAmount;
    public $finalNominalAmount;
    public $irPreview;
    public $regressiveAndFeePreview;

    /**
    # FixedInvestment\Position object

    The FixedInvestment\Position object displays the consolidated position of your
    FixedInvestments between two dates. It is returned by FixedInvestment::position().

    ## Attributes (return-only):
        - initialNominalAmount [integer]: nominal amount invested at the start date, in cents. ex: 161265163 (= R$ 1,612,651.63)
        - depositedAmount [integer]: amount deposited into investments in the period, in cents. ex: 1900000 (= R$ 19,000.00)
        - withdrawnAmount [integer]: amount withdrawn from investments in the period, in cents. ex: 417054 (= R$ 4,170.54)
        - yieldAmount [integer]: gross yield in the period, in cents. ex: 81894 (= R$ 818.94)
        - finalNominalAmount [integer]: nominal amount invested at the end date, in cents. ex: 162829295 (= R$ 1,628,292.95)
        - irPreview [integer]: preview of the income tax (IR) due, in cents. ex: 1256365 (= R$ 12,563.65)
        - regressiveAndFeePreview [integer]: preview of the regressive tax and fees due, in cents. ex: 3824 (= R$ 38.24)
     */
    function __construct(array $params)
    {
        $this->initialNominalAmount = Checks::checkParam($params, "initialNominalAmount");
        $this->depositedAmount = Checks::checkParam($params, "depositedAmount");
        $this->withdrawnAmount = Checks::checkParam($params, "withdrawnAmount");
        $this->yieldAmount = Checks::checkParam($params, "yieldAmount");
        $this->finalNominalAmount = Checks::checkParam($params, "finalNominalAmount");
        $this->irPreview = Checks::checkParam($params, "irPreview");
        $this->regressiveAndFeePreview = Checks::checkParam($params, "regressiveAndFeePreview");

        Checks::checkParams($params);
    }
}
