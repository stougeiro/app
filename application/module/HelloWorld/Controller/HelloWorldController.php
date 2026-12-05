<?php declare(strict_types=1);

namespace App\HelloWorld\Controller;

use App\Core\Http\ControllerAbstract;

use Sourcerer\Contract\Http\HttpMethod;
use Sourcerer\Contract\Http\HttpMethodInterface;
use STDW\Contract\Http\ResponseInterface;


/**
 * Renders the module view over the response accumulated by the middlewares.
 */
final class HelloWorldController extends ControllerAbstract
{
    /** @var list<HttpMethodInterface> */
    protected array $allowed = [HttpMethod::Get];


    /**
     * @return ResponseInterface
     */
    public function get(): ResponseInterface
    {
        return $this->view('hello:helloworld');
    }
}
