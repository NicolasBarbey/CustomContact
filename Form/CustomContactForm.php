<?php

declare(strict_types=1);

namespace CustomContact\Form;

use CustomContact\CustomContact;
use CustomContact\Model\CustomContactQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Regex;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Thelia\Core\Translation\Translator;
use Thelia\Form\BaseForm;

class CustomContactForm extends BaseForm
{
    protected function buildForm(): void
    {
        $codeHelp = $this->trans('Les caractères autorisés sont les lettres, les chiffres le signe - et le signe _');

        $this->formBuilder
            ->add('id', HiddenType::class, [
                'label' => $this->trans('The form ID'),
            ])
            ->add('title', TextType::class, [
                'required' => true,
                'label' => $this->trans('Title'),
            ])
            ->add('code', TextType::class, [
                'required' => true,
                'constraints' => [
                    new Regex('/^[A-Za-z0-9_-]+$/', $codeHelp),
                    new Callback($this->checkUnicity(...)),
                ],
                'label' => $this->trans('Code'),
                'label_attr' => ['help' => $codeHelp],
            ])
            ->add('field_configuration', TextareaType::class, [
                'required' => true,
                'constraints' => [new Callback($this->checkFieldConfiguration(...))],
                'label' => $this->trans('Field configuration'),
            ])
            ->add('receiver_email', TextType::class, [
                'required' => true,
                'label' => $this->trans('Receiver emails'),
                'label_attr' => [
                    'help' => $this->trans('Vous pouvez indiquer une ou plusieurs adresses email séparées par des virgules'),
                ],
            ])
            ->add('return_url', TextType::class, [
                'required' => false,
                'label' => $this->trans('Return url'),
            ])
            ->add('success_message', TextareaType::class, [
                'required' => false,
                'label' => $this->trans('Success message'),
            ]);
    }

    public function checkUnicity(?string $value, ExecutionContextInterface $context): void
    {
        $data = $context->getRoot()->getData();
        $formId = (int) ($data['id'] ?? 0);

        $count = CustomContactQuery::create()
            ->filterByCode($value)
            ->filterById($formId, Criteria::NOT_EQUAL)
            ->count();

        if ($count > 0) {
            $context->addViolation($this->trans(
                'A form with code %code already exists, please une another code.',
                ['%code' => $value]
            ));
        }
    }

    public function checkFieldConfiguration(?string $value, ExecutionContextInterface $context): void
    {
        if (!\is_array(json_decode((string) $value, true))) {
            $context->addViolation($this->trans('The field configuration is not a valid list of fields'));
        }
    }

    /** @param array<string, mixed> $parameters */
    private function trans(string $id, array $parameters = []): string
    {
        return Translator::getInstance()->trans($id, $parameters, CustomContact::DOMAIN_NAME);
    }
}
