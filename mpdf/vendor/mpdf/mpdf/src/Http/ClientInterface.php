<?php

namespace Mpdf\Http;

use WPCF7PDF\Vendor\Psr\Http\Message\RequestInterface;

interface ClientInterface
{

	public function sendRequest(RequestInterface $request);

}
