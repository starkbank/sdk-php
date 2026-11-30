<?php

namespace StarkBank\CostCenter;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class Rule extends SubResource
{

    public $name;
    public $amountTrigger;
    public $approvalsRequired;
    public $eligibles;

    /**
    # CostCenter\Rule object

    The CostCenter\Rule object defines the approvals a payment request needs before it is paid.
    A rule is activated when the request amount is greater than or equal to its amountTrigger, and every
    activated rule must collect approvalsRequired approvals from its eligibles.
    At least one rule of the CostCenter must have amountTrigger=1, two rules cannot have the same set of
    eligibles, and approvalsRequired cannot be greater than the number of eligibles.

    ## Parameters (required):
        - name [string]: rule name. ex: "Default"
        - amountTrigger [integer]: minimum request amount, in cents, that activates the rule. Must be at least 1. ex: 1 (= R$ 0.01)
        - approvalsRequired [integer]: number of approvals the request needs from the eligibles. ex: 1
        - eligibles [list of CostCenter\Eligible objects or arrays]: entities allowed to approve. ex: [new CostCenter\Eligible(["id" => "5656565656565656", "type" => "member"])]
     */
    function __construct(array $params)
    {
        $this->name = Checks::checkParam($params, "name");
        $this->amountTrigger = Checks::checkParam($params, "amountTrigger");
        $this->approvalsRequired = Checks::checkParam($params, "approvalsRequired");
        $this->eligibles = Eligible::parseEligibles(Checks::checkParam($params, "eligibles"));

        Checks::checkParams($params);
    }

    public static function parseRules($rules)
    {
        if (is_null($rules)) {
            return null;
        }
        $parsedRules = [];
        foreach ($rules as $rule) {
            if ($rule instanceof Rule) {
                array_push($parsedRules, $rule);
                continue;
            }
            $ruleMaker = function ($array) {
                return new Rule($array);
            };
            array_push($parsedRules, API::fromApiJson($ruleMaker, $rule));
        }
        return $parsedRules;
    }
}
