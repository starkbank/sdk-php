<?php

namespace StarkBank;
use StarkBank\Utils\Rest;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class BoletoLink extends SubResource
{

    public $id;
    public $url;

    /**
    # BoletoLink object

    The BoletoLink object is the page where a payer sees every boleto issued to them by your workspace.
    The link never expires and cannot be revoked: send it only to the payer.

    ## Attributes (return-only):
        - id [string]: unique id of the link, 32 lowercase hexadecimal characters. ex: "0a1b2c3d4e5f60718293a4b5c6d7e8f9"
        - url [string]: payer page url. ex: "https://my-workspace.sandbox.starkbank.com/boletolink/0a1b2c3d4e5f60718293a4b5c6d7e8f9"
     */
    function __construct(array $params)
    {
        $this->id = Checks::checkParam($params, "id");
        $this->url = Checks::checkParam($params, "url");

        Checks::checkParams($params);
    }

    /**
    # Create a BoletoLink

    Create the BoletoLink of a BoletoCustomer. Called again for the same customer, it returns the same link.

    ## Parameters (required):
        - customerId [string]: BoletoCustomer id. ex: "5656565656565656"

    ## Parameters (optional):
        - emails [array of strings, default null]: emails to send the link to. Each call with emails sends the link to each address again. ex: ["tony@starkindustries.com"]
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - BoletoLink object with updated attributes
     */
    public static function create($customerId, $emails = null, $user = null)
    {
        $payload = ["customerId" => $customerId];
        if (!empty($emails)) {
            $payload["emails"] = $emails;
        }
        $json = Rest::postRaw($user, "boleto-link", $payload)->json();
        return API::fromApiJson(BoletoLink::resource()["maker"], $json["sharedlink"]);
    }

    private static function resource()
    {
        $link = function ($array) {
            return new BoletoLink($array);
        };
        return [
            "name" => "BoletoLink",
            "maker" => $link,
        ];
    }

}
