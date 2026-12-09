<?php

namespace StarkBank;
use StarkBank\Utils\Rest;
use StarkCore\Utils\API;
use StarkCore\Utils\Checks;
use StarkCore\Utils\SubResource;


class PublicKey extends SubResource
{

    public $content;
    public $created;

    /**
    # PublicKey object

    The PublicKey object contains a public key used by Stark Bank to sign its responses, such as webhook messages.
    Use it to verify that a message really came from Stark Bank. The most recent PublicKey is the one currently
    in use by the API; older ones can be used to verify older messages.

    ## Attributes (return-only):
        - content [string]: PEM-encoded public key content. ex: "-----BEGIN PUBLIC KEY-----\nMFYwEAYHKoZIzj0CAQYFK4EEAAoDQgAE...\n-----END PUBLIC KEY-----"
        - created [DateTime]: creation datetime for the PublicKey. ex: new DateTime("2020-03-10 10:30:00.000")
     */
    function __construct(array $params)
    {
        $this->content = Checks::checkParam($params, "content");
        $this->created = Checks::checkDateTime(Checks::checkParam($params, "created"));

        Checks::checkParams($params);
    }

    /**
    # Retrieve PublicKeys

    Receive a generator of PublicKey objects, ordered by creation date from newest to oldest

    ## Parameters (optional):
        - limit [integer, default null]: maximum number of objects to be retrieved. It must be an integer between 1 and 100. Unlimited if null. ex: 1
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - generator of PublicKey objects with updated attributes
     */
    public static function query($options = [], $user = null)
    {
        $cursor = null;
        while (true) {
            [$publicKeys, $cursor] = PublicKey::page(array_merge($options, ["cursor" => $cursor]), $user);
            foreach ($publicKeys as $publicKey) {
                yield $publicKey;
            }
            if (!empty($options["limit"]) || empty($cursor)) {
                break;
            }
        }
    }

    /**
    # Retrieve paged PublicKeys

    Receive a list of up to 100 PublicKey objects, ordered by creation date from newest to oldest,
    and the cursor to the next page. Use this function instead of query if you want to manually page your requests.

    ## Parameters (optional):
        - cursor [string, default null]: cursor returned on the previous page function call
        - limit [integer, default 100]: maximum number of objects to be retrieved. It must be an integer between 1 and 100. ex: 50
        - user [Organization/Project object, default null]: Organization or Project object. Not necessary if StarkBank\Settings::setUser() was set before function call

    ## Return:
        - list of PublicKey objects with updated attributes
        - cursor to retrieve the next page of PublicKey objects
     */
    public static function page($options = [], $user = null)
    {
        // Rest::getPage can't be used: it derives the list key from the resource name's last word ("keys"),
        // but this endpoint returns "publicKeys"
        $query = array_filter($options, fn($value) => !is_null($value));
        $json = Rest::getRaw($user, "public-key", $query)->json();
        $publicKeys = [];
        foreach ($json["publicKeys"] as $publicKeyJson) {
            $publicKeys[] = API::fromApiJson(PublicKey::resource()["maker"], $publicKeyJson);
        }
        return [$publicKeys, $json["cursor"] ?? null];
    }

    private static function resource()
    {
        $publicKey = function ($array) {
            return new PublicKey($array);
        };
        return [
            "name" => "PublicKey",
            "maker" => $publicKey,
        ];
    }

}
