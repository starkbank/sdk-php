<?php

namespace StarkBank;
use StarkBank\Utils\Rest;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class BoletoCustomer extends SubResource
{

    public $id;
    public $name;
    public $taxId;
    public $email;
    public $phone;
    public $tags;
    public $address;
    public $chargeCount;

    /**
    # BoletoCustomer object

    The BoletoCustomer object represents the payer of your boletos. A BoletoCustomer is created with the first boleto
    issued to a tax ID and updated with the name and address of the next boletos issued to it.
    Use it to find the customer id needed to create a BoletoLink.

    ## Attributes (return-only):
        - id [string]: unique id returned when the BoletoCustomer is created. ex: "5656565656565656"
        - name [string]: customer full name. ex: "Anthony Edward Stark"
        - taxId [string]: customer CPF or CNPJ. ex: "012.345.678-90"
        - email [string]: customer email. May be null. ex: "tony@starkindustries.com"
        - phone [string]: customer phone number. May be null. ex: "+5511999999999"
        - tags [array of strings]: array of strings for tagging. ex: ["travel", "food"]
        - address [array]: customer address with the keys streetLine1, streetLine2, district, city, zipCode and stateCode
        - chargeCount [array]: number of boletos of this customer. Keys: "pending" and "overdue". ex: ["pending" => 2, "overdue" => 1]
     */
    function __construct(array $params)
    {
        $this->id = Checks::checkParam($params, "id");
        $this->name = Checks::checkParam($params, "name");
        $this->taxId = Checks::checkParam($params, "taxId");
        $this->email = Checks::checkParam($params, "email");
        $this->phone = Checks::checkParam($params, "phone");
        $this->tags = Checks::checkParam($params, "tags");
        $this->address = Checks::checkParam($params, "address");
        $this->chargeCount = Checks::checkParam($params, "chargeCount");

        Checks::checkParams($params);
    }

    /**
    # Retrieve a specific BoletoCustomer

    Receive a single BoletoCustomer object by passing its id

    ## Parameters (required):
        - id [string]: object unique id. ex: "5656565656565656"

    ## Parameters (optional):
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - BoletoCustomer object with updated attributes
     */
    public static function get($id, $user = null)
    {
        $json = Rest::getRaw($user, "boleto/customer/" . $id)->json();
        return API::fromApiJson(BoletoCustomer::resource()["maker"], $json["customer"]);
    }

    /**
    # Retrieve BoletoCustomers

    Receive a generator of BoletoCustomer objects

    ## Parameters (optional):
        - limit [integer, default null]: maximum number of objects to be retrieved. Unlimited if null. ex: 35
        - taxId [string, default null]: filter for the customer CPF or CNPJ. ex: "012.345.678-90"
        - tags [array of strings, default null]: tags to filter retrieved objects. ex: ["tony", "stark"]
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - generator of BoletoCustomer objects with updated attributes
     */
    public static function query($options = [], $user = null)
    {
        $limit = $options["limit"] ?? null;
        $options["limit"] = is_null($limit) ? null : min($limit, 100);
        $cursor = null;
        while (true) {
            [$customers, $cursor] = BoletoCustomer::page(array_merge($options, ["cursor" => $cursor]), $user);
            foreach ($customers as $customer) {
                yield $customer;
            }
            if (!is_null($limit) || empty($cursor)) {
                break;
            }
        }
    }

    /**
    # Retrieve paged BoletoCustomers

    Receive a list of up to 100 BoletoCustomer objects and the cursor to the next page.
    Use this function instead of query if you want to manually page your requests.

    ## Parameters (optional):
        - cursor [string, default null]: cursor returned on the previous page function call
        - limit [integer, default 100]: maximum number of objects to be retrieved. It must be an integer between 1 and 100. ex: 50
        - taxId [string, default null]: filter for the customer CPF or CNPJ. ex: "012.345.678-90"
        - tags [array of strings, default null]: tags to filter retrieved objects. ex: ["tony", "stark"]
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - list of BoletoCustomer objects with updated attributes
        - cursor to retrieve the next page of BoletoCustomer objects
     */
    public static function page($options = [], $user = null)
    {
        // Rest::getPage can't be used: the endpoint is "boleto/customer", not the "boleto-customer" derived from the name
        $query = array_filter($options, fn($value) => !is_null($value));
        $json = Rest::getRaw($user, "boleto/customer", $query)->json();
        $customers = [];
        foreach ($json["customers"] as $customerJson) {
            $customers[] = API::fromApiJson(BoletoCustomer::resource()["maker"], $customerJson);
        }
        return [$customers, $json["cursor"] ?? null];
    }

    private static function resource()
    {
        $customer = function ($array) {
            return new BoletoCustomer($array);
        };
        return [
            "name" => "BoletoCustomer",
            "maker" => $customer,
        ];
    }

}
