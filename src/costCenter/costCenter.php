<?php

namespace StarkBank;

use StarkBank\CostCenter\Policy;
use StarkBank\CostCenter\Rule;
use StarkBank\CostCenter\User;
use StarkBank\Utils\Rest;
use StarkCore\Utils\Checks;
use StarkCore\Utils\Resource;


class CostCenter extends Resource
{

    public $name;
    public $users;
    public $rules;
    public $selfApproval;
    public $policy;
    public $emailBoxes;
    public $badgeCount;
    public $created;
    public $updated;

    /**
    # CostCenter object

    CostCenters group the PaymentRequests of your Workspace. Each cost center defines who can view and create
    requests in it, the approval rules every request must satisfy before it is paid, and an optional policy
    restricting which payment types and receivers are allowed.
    Approving, denying and scheduling payment requests is done exclusively in the Web Banking, so every payment
    goes through a manual check before it is sent.

    ## Parameters (required):
        - name [string]: cost center name, unique in the Workspace. Must start with "#" and have only lowercase letters and numbers, with words separated by "-" or "_". ex: "#marketing"
        - users [list of CostCenter\User objects or arrays]: entities with access to the cost center and their permissions. ex: [new CostCenter\User(["id" => "5656565656565656", "type" => "member", "permissions" => ["view", "request"]])]
        - rules [list of CostCenter\Rule objects or arrays]: approval rules. At least one rule must have amountTrigger=1. ex: [new CostCenter\Rule(["name" => "Default", "amountTrigger" => 1, "approvalsRequired" => 1, "eligibles" => [new CostCenter\Eligible(["id" => "5656565656565656", "type" => "member"])]])]
        - selfApproval [bool]: whether the entity that created a payment request can also approve it. When false, make sure each rule has enough other eligibles. ex: false

    ## Parameters (optional):
        - policy [CostCenter\Policy object or array, default null]: restrictions on the payment types and receivers allowed in the cost center. ex: new CostCenter\Policy(["paymentTypes" => ["transfer"]])

    ## Attributes (return-only):
        - id [string]: unique id returned when the cost center is created. ex: "5656565656565656"
        - emailBoxes [list of arrays]: email boxes bound to the cost center. Only returned when "emailBoxes" is passed in the expand parameter, and on create and update responses.
        - badgeCount [integer]: number of payment requests in the cost center awaiting an action from the user making the call. ex: 0
        - created [DateTime]: creation datetime for the cost center.
        - updated [DateTime]: latest update datetime for the cost center.
     */
    function __construct(array $params)
    {
        parent::__construct($params);

        $this->name = Checks::checkParam($params, "name");
        $this->users = User::parseUsers(Checks::checkParam($params, "users"));
        $this->rules = Rule::parseRules(Checks::checkParam($params, "rules"));
        $this->selfApproval = Checks::checkParam($params, "selfApproval");
        $this->policy = Policy::parsePolicy(Checks::checkParam($params, "policy"));
        $this->emailBoxes = Checks::checkParam($params, "emailBoxes");
        $this->badgeCount = Checks::checkParam($params, "badgeCount");
        $this->created = Checks::checkDateTime(Checks::checkParam($params, "created"));
        $this->updated = Checks::checkDateTime(Checks::checkParam($params, "updated"));

        Checks::checkParams($params);
    }

    /**
    # Create CostCenter

    Send a single CostCenter for creation in the Stark Bank API

    ## Parameters (required):
        - name [string]: cost center name, unique in the Workspace. Must start with "#" and have only lowercase letters and numbers, with words separated by "-" or "_". ex: "#marketing"
        - users [list of CostCenter\User objects or arrays]: entities with access to the cost center and their permissions. ex: [new CostCenter\User(["id" => "5656565656565656", "type" => "member", "permissions" => ["view", "request"]])]
        - rules [list of CostCenter\Rule objects or arrays]: approval rules. At least one rule must have amountTrigger=1. ex: [new CostCenter\Rule(["name" => "Default", "amountTrigger" => 1, "approvalsRequired" => 1, "eligibles" => [new CostCenter\Eligible(["id" => "5656565656565656", "type" => "member"])]])]
        - selfApproval [bool]: whether the entity that created a payment request can also approve it. ex: false

    ## Parameters (optional):
        - policy [CostCenter\Policy object or array, default null]: restrictions on the payment types and receivers allowed in the cost center. ex: new CostCenter\Policy(["paymentTypes" => ["transfer"]])
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - CostCenter object with updated attributes
     */
    public static function create(array $params, $user = null)
    {
        return Rest::postSingle($user, CostCenter::resource(), new CostCenter($params));
    }

    /**
    # Retrieve a specific CostCenter

    Receive a single CostCenter object previously created in the Stark Bank API by its id

    ## Parameters (required):
        - id [string]: object unique id. ex: "5656565656565656"

    ## Parameters (optional):
        - params [array, default []]: ["expand" => ["emailBoxes"]], list of fields to expand information. Options: ["emailBoxes"]
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - CostCenter object with updated attributes
     */
    public static function get($id, $params = [], $user = null)
    {
        return Rest::getId($user, CostCenter::resource(), $id, $params);
    }

    /**
    # Retrieve CostCenters

    Receive an enumerator of CostCenter objects previously created in the Stark Bank API
    When searching, matches may be spread across pages, so leave limit as null to read every page.

    ## Parameters (optional):
        - limit [integer, default null]: maximum number of objects to be retrieved. Unlimited if null. ex: 35
        - ids [list of strings, default null]: list of ids to filter retrieved objects. ex: ["5656565656565656", "4545454545454545"]
        - search [string, default null]: search cost centers by name. ex: "#marketing"
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - enumerator of CostCenter objects with updated attributes
     */
    public static function query($options = [], $user = null)
    {
        return Rest::getList($user, CostCenter::resource(), $options);
    }

    /**
    # Retrieve paged CostCenters

    Receive a list of up to 100 CostCenter objects previously created in the Stark Bank API and the cursor to the next page.
    Use this function instead of query if you want to manually page your requests.
    When searching, matches may be spread across pages, so keep following the cursor until it is null.

    ## Parameters (optional):
        - cursor [string, default null]: cursor returned on the previous page function call
        - limit [integer, default 100]: maximum number of objects to be retrieved. It must be an integer between 1 and 100. ex: 50
        - ids [list of strings, default null]: list of ids to filter retrieved objects. ex: ["5656565656565656", "4545454545454545"]
        - search [string, default null]: search cost centers by name. ex: "#marketing"
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - list of CostCenter objects with updated attributes
        - cursor to retrieve the next page of CostCenter objects
     */
    public static function page($options = [], $user = null)
    {
        return Rest::getPage($user, CostCenter::resource(), $options);
    }

    /**
    # Update CostCenter entity

    Update a CostCenter by passing its id. At least one parameter must be informed, and the ones left out are kept unchanged.
    users and rules replace the whole list, so send every user or rule the cost center must keep.
    A partial policy clears the restrictions it leaves out. To remove all restrictions, send a policy with every list empty.

    ## Parameters (required):
        - id [string]: CostCenter id. ex: "5656565656565656"

    ## Parameters (optional):
        - name [string, default null]: new cost center name, following the same format as on creation. ex: "#marketing-latam"
        - users [list of CostCenter\User objects or arrays, default null]: new list of entities with access to the cost center.
        - rules [list of CostCenter\Rule objects or arrays, default null]: new list of approval rules, following the same constraints as on creation.
        - selfApproval [bool, default null]: whether the entity that created a payment request can also approve it. ex: true
        - policy [CostCenter\Policy object or array, default null]: new policy. ex: new CostCenter\Policy(["paymentTypes" => ["transfer", "boleto-payment"]])
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - target CostCenter with updated attributes
     */
    public static function update($id, $options = [], $user = null)
    {
        return Rest::patchId($user, CostCenter::resource(), $id, $options);
    }

    /**
    # Delete a CostCenter entity

    Delete a CostCenter previously created in the Stark Bank API. This action cannot be undone.
    Payment requests still pending in the cost center are not canceled, so resolve them before deleting it.

    ## Parameters (required):
        - id [string]: CostCenter unique id. ex: "5656565656565656"

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - deleted CostCenter object
     */
    public static function delete($id, $user = null)
    {
        return Rest::deleteId($user, CostCenter::resource(), $id);
    }

    private static function resource()
    {
        $costCenter = function ($array) {
            return new CostCenter($array);
        };
        return [
            "name" => "CostCenter",
            "maker" => $costCenter,
        ];
    }
}
