<?php

declare(strict_types=1);

namespace CustomContact\EventListener;

use CustomContact\CustomContact;
use CustomContact\Event\CustomContactEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Thelia\Mailer\MailerFactory;
use Thelia\Model\ConfigQuery;

class CustomContactEventListener implements EventSubscriberInterface
{
    public function __construct(
        protected MailerFactory $mailer,
    ) {
    }

    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            CustomContactEvent::SUBMIT => ['sendCustomerContact', 128],
        ];
    }

    public function sendCustomerContact(CustomContactEvent $event): void
    {
        $customContact = $event->getCustomContact();

        $destinationEmails = array_filter(array_map('trim', explode(',', (string) $customContact->getEmail())));

        $fields = json_decode((string) $customContact->getFieldConfiguration(), true, 512, \JSON_THROW_ON_ERROR);

        // A "select-contact" field lets the visitor choose the recipient: the chosen address replaces the configured ones.
        $labelSelectListContact = null;

        foreach ($fields as $field) {
            if (isset($field['type']) && 'select-contact' === $field['type']) {
                $labelSelectListContact = $field['label'];
                break;
            }
        }

        if (null !== $labelSelectListContact) {
            foreach ($event->getFields() as $key => $field) {
                if ($labelSelectListContact === $key && \is_string($field) && false !== filter_var($field, \FILTER_VALIDATE_EMAIL)) {
                    $this->sendEmail($field, (string) $customContact->getTitle(), $event);

                    return;
                }
            }
        }

        if ([] === $destinationEmails) {
            $destinationEmails = [ConfigQuery::getStoreEmail()];
        }

        foreach ($destinationEmails as $emailAddress) {
            $this->sendEmail((string) $emailAddress, (string) $customContact->getTitle(), $event);
        }
    }

    protected function sendEmail(string $email, string $title, CustomContactEvent $event): void
    {
        $emailService = $this->mailer->createEmailMessage(
            CustomContact::MAIL_CUSTOM_CONTACT,
            [ConfigQuery::getStoreEmail() => $title],
            [$email => ConfigQuery::getStoreName()],
            [
                'form_title' => $title,
                'store_name' => ConfigQuery::getStoreName(),
                'fields' => $event->getFields(),
            ]
        );

        foreach ($event->getFileFields() as $fileField) {
            /** @var UploadedFile $file */
            foreach ((array) $fileField as $file) {
                $emailService->attach($file->getContent(), $file->getClientOriginalName());
            }
        }

        $emailService->subject($title);

        $this->mailer->send($emailService);
    }
}
