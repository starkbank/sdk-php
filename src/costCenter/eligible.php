<?php

namespace StarkBank\CostCenter;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class Eligible extends SubResource
{

    public $id;
    public $type;
    public $name;
    public $email;
    public $pictureUrl;
    public $status;

    /**
    # CostCenter\Eligible object

    The CostCenter\Eligible object identifies an entity allowed to approve the payment requests that activate a CostCenter\Rule.

    ## Parameters (required):
        - id [string]: unique id of the entity allowed to approve. ex: "5656565656565656"
        - type [string]: entity type. Options: "member", "project", "organization", "box" or "system"

    ## Attributes (return-only):
        - name [string]: entity name. ex: "Tony Stark"
        - email [string]: entity email. ex: "tony@starkbank.com"
        - pictureUrl [string]: entity profile picture URL
        - status [string]: entity status. ex: "active"
     */
    function __construct(array $params)
    {
        $this->id = Checks::checkParam($params, "id");
        $this->type = Checks::checkParam($params, "type");
        $this->name = Checks::checkParam($params, "name");
        $this->email = Checks::checkParam($params, "email");
        $this->pictureUrl = Checks::checkParam($params, "pictureUrl");
        $this->status = Checks::checkParam($params, "status");

        Checks::checkParams($params);
    }

    public static function parseEligibles($eligibles)
    {
        if (is_null($eligibles)) {
            return null;
        }
        $parsedEligibles = [];
        foreach ($eligibles as $eligible) {
            if ($eligible instanceof Eligible) {
                array_push($parsedEligibles, $eligible);
                continue;
            }
            $eligibleMaker = function ($array) {
                return new Eligible($array);
            };
            array_push($parsedEligibles, API::fromApiJson($eligibleMaker, $eligible));
        }
        return $parsedEligibles;
    }
}
