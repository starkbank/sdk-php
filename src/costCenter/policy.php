<?php

namespace StarkBank\CostCenter;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class Policy extends SubResource
{

    public $paymentTypes;
    public $allowedTaxIds;
    public $allowedPixKeys;
    public $allowedAccounts;

    /**
    # CostCenter\Policy object

    The CostCenter\Policy object restricts the payments that can be requested in a CostCenter.
    An empty or missing list means no restriction on that dimension.
    allowedTaxIds, allowedPixKeys and allowedAccounts are evaluated together: a payment passes if it matches
    at least one of the restrictions it can be compared to. A payment that carries none of the restricted data,
    such as a utility payment, is not blocked by them, so use paymentTypes to block those.
    The policy is checked when the request is created and again right before the payment is sent.

    ## Parameters (optional):
        - paymentTypes [list of strings, default null]: allowed payment types. Options: "transfer", "boleto-payment", "utility-payment", "tax-payment", "darf-payment", "brcode-payment", "starkcode-payment", "transaction", "str-bacen-payment", "str-internal-request", "str-external-request", "str-institution-request" or "str-institution-reversal". ex: ["transfer", "brcode-payment"]
        - allowedTaxIds [list of strings, default null]: up to 100 receiver CPFs or CNPJs, with or without punctuation. ex: ["20.018.183/0001-80"]
        - allowedPixKeys [list of strings, default null]: up to 100 receiver Pix keys. ex: ["tony@starkbank.com"]
        - allowedAccounts [list of arrays, default null]: up to 100 receiver accounts, each with "bankCode", "branchCode", "accountNumber" and "taxId", all mandatory. ex: [["bankCode" => "20018183", "branchCode" => "0001", "accountNumber" => "6341320293413440", "taxId" => "20.018.183/0001-80"]]
     */
    function __construct(array $params)
    {
        $this->paymentTypes = Checks::checkParam($params, "paymentTypes");
        $this->allowedTaxIds = Checks::checkParam($params, "allowedTaxIds");
        $this->allowedPixKeys = Checks::checkParam($params, "allowedPixKeys");
        $this->allowedAccounts = Checks::checkParam($params, "allowedAccounts");

        Checks::checkParams($params);
    }

    public static function parsePolicy($policy)
    {
        if (is_null($policy)) {
            return null;
        }
        if ($policy instanceof Policy) {
            return $policy;
        }
        $policyMaker = function ($array) {
            return new Policy($array);
        };
        return API::fromApiJson($policyMaker, $policy);
    }
}
