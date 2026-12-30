<?php

namespace StarkBank;
use StarkBank\Utils\Rest;
use StarkBank\FixedInvestment\Position;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\Resource;
use StarkCore\Utils\StarkDate;


class FixedInvestment extends Resource
{

    public $amount;
    public $type;
    public $due;
    public $tags;
    public $nominalAmount;
    public $yieldAmount;
    public $tax;
    public $taxes;
    public $startDate;
    public $interest;
    public $interestType;
    public $status;
    public $transactions;
    public $created;
    public $updated;

    /**
    # FixedInvestment object

    A FixedInvestment applies your account balance in a digital fixed income product indexed to the CDI.
    When you initialize a FixedInvestment, the entity will not be automatically
    created in the Stark Bank API. The 'create' function sends the objects
    to the Stark Bank API and returns the array of created objects.
    Investments can be created at any time, but they only start to yield on the same day when created
    on a business day from 10 AM to 5 PM, Brasilia time (GMT-3). Investments created outside this window
    start to yield on the next business day. The minimum amount to be invested is 100000 (= R$ 1,000.00),
    and a partial withdrawal must leave at least 100000 (= R$ 1,000.00) in the investment.

    ## Parameters (required):
        - amount [integer]: amount available in the investment in cents. It changes with the yield, the taxes and every withdrawal. ex: 101360 (= R$ 1,013.60)
        - type [string]: investment type. Options: "deposit" (uses the account balance)

    ## Parameters (optional):
        - due [DateTime or string, default null]: due datetime of the investment. If not informed, it is set by Stark Bank. ex: "2027-11-13T09:30:00.000000+00:00"
        - tags [array of strings, default []]: array of strings for reference when searching for investments. ex: ["reserve", "monthly"]

    ## Attributes (return-only):
        - id [string]: unique id returned when the FixedInvestment is created. ex: "5656565656565656"
        - nominalAmount [integer]: amount originally invested in cents. It does not change after withdrawals. ex: 100000 (= R$ 1,000.00)
        - yieldAmount [integer]: gross yield of the investment in cents. ex: 1754 (= R$ 17.54)
        - tax [integer]: total amount of taxes in cents, the sum of the amounts in taxes. ex: 394 (= R$ 3.94)
        - taxes [array of arrays]: array of taxes with type and amount. ex: [["type" => "ir", "amount" => 394]]
        - startDate [string]: date the investment starts to yield. ex: "2025-02-13"
        - interest [float]: percentage of the index paid by the investment. ex: 100 (= 100% of the CDI)
        - interestType [string]: index the investment yields over. ex: "cdi"
        - status [string]: current FixedInvestment status. ex: "processing", "active", "failed" or "voided"
        - transactions [array of arrays]: ledger transactions linked to the investment. The first one is the deposit into the investment, and each following one is a withdrawal. ex: [["id" => "5656565656565656"]]
        - created [DateTime]: creation datetime for the FixedInvestment. ex: "2020-03-10 10:30:00.000"
        - updated [DateTime]: latest update datetime for the FixedInvestment. ex: "2020-03-10 10:30:00.000"
     */
    function __construct(array $params)
    {
        parent::__construct($params);

        $this->amount = Checks::checkParam($params, "amount");
        $this->type = Checks::checkParam($params, "type");
        $this->due = Checks::checkDateTime(Checks::checkParam($params, "due"));
        $this->tags = Checks::checkParam($params, "tags");
        $this->nominalAmount = Checks::checkParam($params, "nominalAmount");
        $this->yieldAmount = Checks::checkParam($params, "yieldAmount");
        $this->tax = Checks::checkParam($params, "tax");
        $this->taxes = Checks::checkParam($params, "taxes");
        $this->startDate = Checks::checkParam($params, "startDate");
        $this->interest = Checks::checkParam($params, "interest");
        $this->interestType = Checks::checkParam($params, "interestType");
        $this->status = Checks::checkParam($params, "status");
        $this->transactions = Checks::checkParam($params, "transactions");
        $this->created = Checks::checkDateTime(Checks::checkParam($params, "created"));
        $this->updated = Checks::checkDateTime(Checks::checkParam($params, "updated"));

        Checks::checkParams($params);
    }

    /**
    # Create FixedInvestments

    Send an array of FixedInvestment objects for creation in the Stark Bank API

    ## Parameters (required):
        - investments [array of FixedInvestment objects]: array of FixedInvestment objects to be created in the API

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - array of FixedInvestment objects with updated attributes
     */
    public static function create($investments, $user = null)
    {
        return Rest::post($user, FixedInvestment::resource(), $investments);
    }

    /**
    # Retrieve a specific FixedInvestment

    Receive a single FixedInvestment object previously created in the Stark Bank API by its id

    ## Parameters (required):
        - id [string]: object unique id. ex: "5656565656565656"

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - FixedInvestment object with updated attributes
     */
    public static function get($id, $user = null)
    {
        return Rest::getId($user, FixedInvestment::resource(), $id);
    }

    /**
    # Retrieve FixedInvestments

    Receive an enumerator of FixedInvestment objects previously created in the Stark Bank API

    ## Parameters (optional):
        - limit [integer, default null]: maximum number of objects to be retrieved. Unlimited if null. ex: 35
        - after [DateTime or string, default null]: date filter for objects created only after specified date. ex: "2020-04-03"
        - before [DateTime or string, default null]: date filter for objects created only before specified date. ex: "2020-04-03"
        - status [array of strings, default null]: filter for status of retrieved objects. ex: ["active", "voided"]
        - sort [string, default "-created"]: sort order considered in response. Valid options are "created" or "-created".
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - enumerator of FixedInvestment objects with updated attributes
     */
    public static function query($options = [], $user = null)
    {
        $options["after"] = new StarkDate(Checks::checkParam($options, "after"));
        $options["before"] = new StarkDate(Checks::checkParam($options, "before"));
        return Rest::getList($user, FixedInvestment::resource(), $options);
    }

    /**
    # Retrieve paged FixedInvestments

    Receive an array of up to 100 FixedInvestment objects previously created in the Stark Bank API and the cursor to the next page.
    Use this function instead of query if you want to manually page your requests.

    ## Parameters (optional):
        - cursor [string, default null]: cursor returned on the previous page function call
        - limit [integer, default 100]: maximum number of objects to be retrieved. It must be an integer between 1 and 100. ex: 50
        - after [DateTime or string, default null]: date filter for objects created only after specified date. ex: "2020-04-03"
        - before [DateTime or string, default null]: date filter for objects created only before specified date. ex: "2020-04-03"
        - status [array of strings, default null]: filter for status of retrieved objects. ex: ["active", "voided"]
        - sort [string, default "-created"]: sort order considered in response. Valid options are "created" or "-created".
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - array of FixedInvestment objects with updated attributes
        - cursor to retrieve the next page of FixedInvestment objects
     */
    public static function page($options = [], $user = null)
    {
        $options["after"] = new StarkDate(Checks::checkParam($options, "after"));
        $options["before"] = new StarkDate(Checks::checkParam($options, "before"));
        return Rest::getPage($user, FixedInvestment::resource(), $options);
    }

    /**
    # Withdraw from FixedInvestments

    Withdraw from one or more FixedInvestments by setting the amount that remains in each of them.
    The difference is withdrawn. The investment stays active while the withdrawal is processed,
    and a full withdrawal makes it voided.

    ## Parameters (required):
        - investments [array of arrays]: array of withdrawals, each with the investment "id" and the "amount" in cents that remains in it. Send 0 to withdraw everything. For a partial withdrawal, at least 100000 (= R$ 1,000.00) must remain. ex: [["id" => "5656565656565656", "amount" => 500000]]

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - array of FixedInvestment objects with updated attributes
     */
    public static function patch($investments, $user = null)
    {
        return Rest::patchMulti($user, FixedInvestment::resource(), $investments);
    }

    /**
    # Retrieve the FixedInvestment position

    Receive the consolidated position of your FixedInvestments between two dates

    ## Parameters (required):
        - after [DateTime or string]: start date of the position. ex: "2026-11-26"
        - before [DateTime or string]: end date of the position. ex: "2027-11-26"

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was used before function call

    ## Return:
        - FixedInvestment\Position object with the consolidated amounts of the period
     */
    public static function position($after, $before, $user = null)
    {
        $path = API::endpoint(FixedInvestment::resource()["name"]) . "/position";
        $query = [
            "after" => new StarkDate($after),
            "before" => new StarkDate($before),
        ];
        $json = Rest::getRaw($user, $path, $query)->json();
        $position = function ($array) {
            return new Position($array);
        };
        return API::fromApiJson($position, $json["response"]);
    }

    private static function resource()
    {
        $fixedInvestment = function ($array) {
            return new FixedInvestment($array);
        };
        return [
            "name" => "FixedInvestment",
            "maker" => $fixedInvestment,
        ];
    }
}
