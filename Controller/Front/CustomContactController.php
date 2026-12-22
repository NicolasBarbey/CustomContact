<?php

declare(strict_types=1);

namespace CustomContact\Controller\Front;

use CustomContact\Event\CustomContactEvent;
use CustomContact\Model\CustomContact;
use CustomContact\Model\CustomContactQuery;
use CustomContact\Service\SubmissionSanitizer;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Thelia\Controller\Front\BaseFrontController;
use Thelia\Tools\URL;

#[Route('/custom_contact/{code}', name: 'front_custom_contact_', requirements: ['code' => '[A-Za-z0-9_-]+'])]
class CustomContactController extends BaseFrontController
{
    #[Route('', name: 'view', methods: ['GET'])]
    public function viewAction(string $code): Response
    {
        $customContact = $this->findForm($code);

        $fields = json_decode((string) $customContact->getFieldConfiguration(), true);

        return $this->render('custom_contact/form', [
            'custom_contact' => $customContact,
            'fields' => \is_array($fields) ? $fields : [],
            'code' => $code,
        ]);
    }

    #[Route('', name: 'send', methods: ['POST'])]
    public function sendCustomContact(
        EventDispatcherInterface $dispatcher,
        SubmissionSanitizer $sanitizer,
        Request $request,
        string $code,
    ): Response {
        $successUrl = URL::getInstance()->absoluteUrl('/custom_contact/'.$code.'/success');
        $postedFields = $request->request->all();

        // A bot is told it succeeded, and nothing is sent.
        if ($sanitizer->isBot($postedFields)) {
            return new RedirectResponse($successUrl);
        }

        $customContact = $this->findForm($code);

        $dispatcher->dispatch(
            new CustomContactEvent(
                $customContact,
                $sanitizer->serialise($postedFields),
                $request->files->all()
            ),
            CustomContactEvent::SUBMIT
        );

        if ($customContact->getReturnUrl()) {
            return new RedirectResponse(URL::getInstance()->absoluteUrl($customContact->getReturnUrl()));
        }

        return new RedirectResponse($successUrl);
    }

    #[Route('/success', name: 'success', methods: ['GET'])]
    public function success(string $code): Response
    {
        return $this->render('custom_contact/success', [
            'code' => $code,
            'successMessage' => $this->findForm($code)->getSuccessMessage(),
        ]);
    }

    private function findForm(string $code): CustomContact
    {
        return CustomContactQuery::create()->findOneByCode($code)
            ?? throw new NotFoundHttpException();
    }
}
