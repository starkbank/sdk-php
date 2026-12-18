<?php

namespace Test\Event;

use \Exception;
use StarkBank\Event;
use StarkBank\Event\Attempt;
use StarkCore\Error\InvalidSignatureError;


class TestEvent
{

    const CONTENT = '{"event": {"attempt": 0, "created": "2026-12-18T19:51:53.538191+00:00", "delivered": null, "deliveredTo": [], "dependencyId": null, "id": "4674945324417024", "log": {"authentication": "", "created": "2026-12-18T19:50:20.462731+00:00", "errors": [], "id": "5865910508191744", "invoice": {"amount": 12591, "brcode": "00020101021226890014br.gov.bcb.pix2567brcode-h.sandbox.starkinfra.com/v2/7162a22bb40142a8a2b7f96a889e0b735204000053039865802BR5925Empresa Mock 20018183 Ltd6009Sao Paulo62070503***6304D97C", "created": "2026-12-18T19:50:20.457191+00:00", "descriptions": [], "discountAmount": 0, "discounts": [], "displayDescription": "", "due": "2026-12-20T19:50:20.073155+00:00", "expiration": 1, "fee": 0, "fine": 0.0, "fineAmount": 0, "id": "4740010601349120", "interest": 0.0, "interestAmount": 0, "link": "https://starkv2.sandbox.starkbank.com/invoicelink/7162a22bb40142a8a2b7f96a889e0b73", "metadata": {}, "name": "Sim", "nominalAmount": 12591, "pdf": "https://sandbox.api.starkbank.com/v2/invoice/7162a22bb40142a8a2b7f96a889e0b73.pdf", "reversalDisplayDescription": "", "rules": [], "splits": [], "status": "created", "tags": [], "taxId": "883.444.530-97", "transactionIds": [], "updated": "2026-12-18T19:50:24.635742+00:00"}, "type": "created"}, "nextAttemptTime": "2026-12-18T19:51:53.538191+00:00", "subscription": "invoice", "workspaceId": "6341320293482496"}}';
    const VALID_SIGNATURE = "MEUCIEswQEcczGFzK6GUYodbxPnI9/7NhTWNImlCzxw40b5TAiEA+6Qhkcd1JhSHMAaCSIdPRL6sUb7V1gu/Y1pwKzMus5A=";
    const INVALID_SIGNATURE = "MEUCIQDOpo1j+V40DNZK2URL2786UQK/8mDXon9ayEd8U0/l7AIgYXtIZJBTs8zCRR3vmted6Ehz/qfw1GRut/eYyvf1yOk=";

    public function queryAndDelete()
    {
        $events = iterator_to_array(Event::query(["limit" => 100, "isDelivered" => true]));
        if (count($events) == 0)
            throw new Exception("failed");
        if (count($events) > 100)
            throw new Exception("failed");
        $event = $events[array_rand($events, 1)];

        if ($event->isDelivered != true)
            throw new Exception("failed");

        $deleted = Event::delete($event->id);

        if (is_null($event->id) | $event->id != $deleted->id) {
            throw new Exception("failed");
        }
    }

    public function queryAttempts()
    {
        $events = iterator_to_array(Event::query(["limit" => 5, "isDelivered" => false]));

        $eventIds = array_map(function ($event) {
            return $event->id;
        }, $events);

        $attempts = iterator_to_array(Attempt::query(["eventIds" => $eventIds]));

        if (count($attempts) == 0)
            throw new Exception("failed");
    }

    public function getAttemptsPage()
    {
        $ids = [];
        $cursor = null;
        for ($i=0; $i < 2; $i++) { 
            list($page, $cursor) = Attempt::page($options = ["limit" => 5, "cursor" => $cursor]);
            foreach ($page as $attempt) {
                if (in_array($attempt->id, $ids)) {
                    throw new Exception("failed");
                }
                array_push($ids, $attempt->id);
            }
            if ($cursor == null) {
                break;
            }
        }
        if (count($ids) != 10) {
            throw new Exception("failed");
        }
    }

    public function queryGetAndUpdate()
    {
        $events = iterator_to_array(Event::query(["limit" => 1, "isDelivered" => false, "before" => "2030-01-01"]));

        if (count($events) != 1) {
            throw new Exception("failed");
        }

        $event = Event::get($events[0]->id);

        if ($events[0]->id != $event->id) {
            throw new Exception("failed");
        }

        $event = Event::update($event->id, ["isDelivered" => true]);
    }

    public function getPage()
    {
        $ids = [];
        $cursor = null;
        for ($i=0; $i < 2; $i++) { 
            list($page, $cursor) = Event::page($options = ["limit" => 5, "cursor" => $cursor]);
            foreach ($page as $event) {
                if (in_array($event->id, $ids)) {
                    throw new Exception("failed");
                }
                array_push($ids, $event->id);
            }
            if ($cursor == null) {
                break;
            }
        }
        if (count($ids) != 10) {
            throw new Exception("failed");
        }
    }

    public function parseRight()
    {
        $event_1 = Event::parse(self::CONTENT, self::VALID_SIGNATURE);
        $event_2 = Event::parse(self::CONTENT, self::VALID_SIGNATURE); // using cache

        // print_r instead of ==: the invoice log holds DateInterval objects, which PHP cannot compare with ==
        if (print_r($event_1, true) !== print_r($event_2, true)) {
            throw new Exception("failed");
        }
    }

    public function parseWrong()
    {
        $error = false;
        try {
            $event = Event::parse(self::CONTENT, self::INVALID_SIGNATURE);
        } catch (InvalidSignatureError $e) {
            $error = true;
        }

        if (!$error) {
            throw new Exception("failed");
        }
    }

    public function parseMalformed()
    {
        $error = false;
        try {
            $event = Event::parse(self::CONTENT, "something is definitely wrong");
        } catch (InvalidSignatureError $e) {
            $error = true;
        }

        if (!$error) {
            throw new Exception("failed");
        }
    }
}

echo "\n\nEvent:";

$test = new TestEvent();

echo "\n\t- query and delete";
$test->queryAndDelete();
echo " - OK";

echo "\n\t- query attempts";
$test->queryAttempts();
echo " - OK";

echo "\n\t- get attempts page";
$test->getAttemptsPage();
echo " - OK";

echo "\n\t- query, get and update";
$test->queryGetAndUpdate();
echo " - OK";

echo "\n\t- get page";
$test->getPage();
echo " - OK";

echo "\n\t- parse right";
$test->parseRight();
echo " - OK";

echo "\n\t- parse wrong";
$test->parseWrong();
echo " - OK";

echo "\n\t- parse malformed";
$test->parseMalformed();
echo " - OK";