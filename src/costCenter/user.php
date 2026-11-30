<?php

namespace StarkBank\CostCenter;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class User extends SubResource
{

    public $id;
    public $type;
    public $permissions;
    public $name;
    public $email;
    public $pictureUrl;
    public $status;

    /**
    # CostCenter\User object

    The CostCenter\User object grants a member, project or other entity access to a CostCenter.

    ## Parameters (required):
        - id [string]: unique id of the entity receiving access. ex: "5656565656565656"
        - type [string]: entity type. Options: "member", "project", "organization", "box" or "system"
        - permissions [list of strings]: permissions granted to the entity. Options: "view" (see the cost center and its requests), "request" (create payment requests) and "schedule" (schedule approved requests in the Web Banking). ex: ["view", "request"]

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
        $this->permissions = Checks::checkParam($params, "permissions");
        $this->name = Checks::checkParam($params, "name");
        $this->email = Checks::checkParam($params, "email");
        $this->pictureUrl = Checks::checkParam($params, "pictureUrl");
        $this->status = Checks::checkParam($params, "status");

        Checks::checkParams($params);
    }

    public static function parseUsers($users)
    {
        if (is_null($users)) {
            return null;
        }
        $parsedUsers = [];
        foreach ($users as $user) {
            if ($user instanceof User) {
                array_push($parsedUsers, $user);
                continue;
            }
            $userMaker = function ($array) {
                return new User($array);
            };
            array_push($parsedUsers, API::fromApiJson($userMaker, $user));
        }
        return $parsedUsers;
    }
}
