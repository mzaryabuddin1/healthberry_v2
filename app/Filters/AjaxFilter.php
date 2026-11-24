<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * For AJAX requests, turns the app's normal "redirect with flash message" responses
 * into JSON so forms can be submitted without a page reload (see public/assets/js/hb-ajax.js).
 */
class AjaxFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (! $request->isAJAX()) {
            return;
        }
        $code = $response->getStatusCode();
        if ($code < 300 || $code >= 400) {
            return;
        }

        $s       = session();
        $success = $s->getFlashdata('success');
        $error   = $s->getFlashdata('error');
        $errors  = (array) ($s->getFlashdata('errors') ?? []);
        $reload  = (bool) $s->getFlashdata('show_exception');
        $loc     = $response->getHeaderLine('Location');

        // The browser stays on this page, so the one-time messages must not reappear on the next load.
        foreach (['success', 'error', 'errors', '_ci_old_input'] as $k) {
            $s->remove($k);
        }

        $messages = $errors ?: ($error ? [$error] : []);
        $ok       = $messages === [] && ! str_contains($loc, '/login');

        $response->removeHeader('Location');
        $response->setStatusCode(200)->setJSON([
            'ok'       => $ok,
            'message'  => $success ?: ($ok ? 'Done.' : ''),
            'errors'   => array_values(array_unique(array_map('strval', $messages))),
            'redirect' => $loc,
            'reload'   => $reload,
            'csrf'     => ['name' => csrf_token(), 'hash' => csrf_hash()],
        ]);

        return $response;
    }
}
