<?php

declare(strict_types=1);

namespace Waaz\SyliusFedexPlugin\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ShippingGatewayType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('client_id', TextType::class, [
                'label' => 'waaz.ui.fedex_client_id',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('client_secret', PasswordType::class, [
                'label' => 'waaz.ui.fedex_client_secret',
                'always_empty' => false,
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('account_number', TextType::class, [
                'label' => 'waaz.ui.fedex_account_number',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('environment', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_environment',
                'choices' => [
                    'waaz.ui.fedex.sandbox' => 'sandbox',
                    'waaz.ui.fedex.production' => 'production',
                ],
            ])
            ->add('service_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_service_type',
                'choices' => [
                    'waaz.ui.fedex.service.priority_overnight' => 'PRIORITY_OVERNIGHT',
                    'waaz.ui.fedex.service.fedex_first' => 'FEDEX_FIRST',
                    'waaz.ui.fedex.service.fedex_priority_express' => 'FEDEX_PRIORITY_EXPRESS',
                    'waaz.ui.fedex.service.fedex_priority' => 'FEDEX_PRIORITY',
                    'waaz.ui.fedex.service.fedex_priority_express_freight' => 'FEDEX_PRIORITY_EXPRESS_FREIGHT',
                    'waaz.ui.fedex.service.fedex_priority_freight' => 'FEDEX_PRIORITY_FREIGHT',
                    'waaz.ui.fedex.service.fedex_economy_select' => 'FEDEX_ECONOMY_SELECT',
                    'waaz.ui.fedex.service.fedex_international_priority_express' => 'FEDEX_INTERNATIONAL_PRIORITY_EXPRESS',
                    'waaz.ui.fedex.service.international_priority_freight' => 'INTERNATIONAL_PRIORITY_FREIGHT',
                    'waaz.ui.fedex.service.fedex_international_priority' => 'FEDEX_INTERNATIONAL_PRIORITY',
                    'waaz.ui.fedex.service.fedex_international_connect_plus' => 'FEDEX_INTERNATIONAL_CONNECT_PLUS',
                    'waaz.ui.fedex.service.international_economy' => 'INTERNATIONAL_ECONOMY',
                    'waaz.ui.fedex.service.international_economy_freight' => 'INTERNATIONAL_ECONOMY_FREIGHT',
                    'waaz.ui.fedex.service.fedex_international_deferred_freight' => 'FEDEX_INTERNATIONAL_DEFERRED_FREIGHT',
                    'waaz.ui.fedex.service.international_first' => 'INTERNATIONAL_FIRST',
                    'waaz.ui.fedex.service.international_priority_distribution' => 'INTERNATIONAL_PRIORITY_DISTRIBUTION',
                    'waaz.ui.fedex.service.international_distribution_freight' => 'INTERNATIONAL_DISTRIBUTION_FREIGHT',
                    'waaz.ui.fedex.service.international_economy_distribution' => 'INTERNATIONAL_ECONOMY_DISTRIBUTION',
                    'waaz.ui.fedex.service.fedex_regional_economy' => 'FEDEX_REGIONAL_ECONOMY',
                    'waaz.ui.fedex.service.fedex_regional_economy_freight' => 'FEDEX_REGIONAL_ECONOMY_FREIGHT',
                ],
            ])
            ->add('dropoff_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_dropoff_type',
                'choices' => [
                    'waaz.ui.fedex.dropoff.use_scheduled_pickup' => 'USE_SCHEDULED_PICKUP',
                    'waaz.ui.fedex.dropoff.dropoff_at_fedex_location' => 'DROPOFF_AT_FEDEX_LOCATION',
                    'waaz.ui.fedex.dropoff.contact_fedex_to_schedule' => 'CONTACT_FEDEX_TO_SCHEDULE',
                ],
            ])
            ->add('packaging_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_packaging_type',
                'choices' => [
                    'waaz.ui.fedex.packaging.your_packaging' => 'YOUR_PACKAGING',
                    'waaz.ui.fedex.packaging.fedex_box' => 'FEDEX_BOX',
                    'waaz.ui.fedex.packaging.fedex_envelope' => 'FEDEX_ENVELOPE',
                    'waaz.ui.fedex.packaging.fedex_pak' => 'FEDEX_PAK',
                    'waaz.ui.fedex.packaging.fedex_tube' => 'FEDEX_TUBE',
                ],
            ])
            ->add('label_image_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_label_image_type',
                'choices' => [
                    'Laser (feuille d’étiquettes)' => [
                        'PDF' => 'PDF',
                        'PNG' => 'PNG',
                    ],
                    'Zebra thermique' => 'ZPLII',
                    'Eltron thermique' => 'EPL2',
                ],
            ])
            ->add('label_stock_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_label_stock_type',
                'choices' => [
                    'Laser — feuilles d’étiquettes' => [
                        '4 x 6' => 'PAPER_4X6',
                        '4 x 6.75' => 'PAPER_4X675',
                        '4 x 8' => 'PAPER_4X8',
                        '4 x 9' => 'PAPER_4X9',
                    ],
                    'Laser — papier lettre' => [
                        'Demi-feuille supérieure (8.5 x 11)' => 'PAPER_85X11_TOP_HALF_LABEL',
                        'Demi-feuille inférieure (8.5 x 11)' => 'PAPER_85X11_BOTTOM_HALF_LABEL',
                        'Lettre' => 'PAPER_LETTER',
                        '7 x 4.75' => 'PAPER_7X475',
                    ],
                    'Thermique — sans Doc-Tab' => [
                        '4 x 6' => 'STOCK_4X6',
                        '4 x 6.75' => 'STOCK_4X675',
                        '4 x 8' => 'STOCK_4X8',
                        '4 x 9' => 'STOCK_4X9',
                    ],
                    'Thermique — avec Doc-Tab' => [
                        '4 x 6.75 — Doc-Tab avant' => 'STOCK_4X675_LEADING_DOC_TAB',
                        '4 x 6.75 — Doc-Tab arrière' => 'STOCK_4X675_TRAILING_DOC_TAB',
                        '4 x 9 — Doc-Tab avant' => 'STOCK_4X9_LEADING_DOC_TAB',
                        '4 x 9 — Doc-Tab arrière' => 'STOCK_4X9_TRAILING_DOC_TAB',
                    ],
                ],
            ])
            ->add('shipper_person_name', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_person_name',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('shipper_company_name', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_company_name',
                'required' => false,
            ])
            ->add('shipper_phone_number', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_phone_number',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('shipper_email_address', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_email_address',
                'required' => false,
            ])
            ->add('shipper_address1', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_address1',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('shipper_address2', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_address2',
                'required' => false,
            ])
            ->add('shipper_city', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_city',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('shipper_postal_code', TextType::class, [
                'label' => 'waaz.ui.fedex_shipper_postal_code',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('shipper_country_code', CountryType::class, [
                'label' => 'waaz.ui.fedex_shipper_country_code',
                'data' => 'FR',
                'constraints' => [
                    new NotBlank(['groups' => ['bitbag']]),
                ],
            ])
            ->add('notify_recipient', CheckboxType::class, [
                'label' => 'waaz.ui.fedex_notify_recipient',
                'help' => 'waaz.ui.fedex_notify_recipient_help',
                'required' => false,
            ])
            ->add('notify_recipient_sms', CheckboxType::class, [
                'label' => 'waaz.ui.fedex_notify_recipient_sms',
                'help' => 'waaz.ui.fedex_notify_recipient_sms_help',
                'required' => false,
            ])
            ->add('notification_event_types', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_notification_event_types',
                'help' => 'waaz.ui.fedex_notification_event_types_help',
                'required' => false,
                'multiple' => true,
                'choices' => [
                    'waaz.ui.fedex.notification_event.on_delivery' => 'ON_DELIVERY',
                    'waaz.ui.fedex.notification_event.on_estimated_delivery' => 'ON_ESTIMATED_DELIVERY',
                    'waaz.ui.fedex.notification_event.on_shipment' => 'ON_SHIPMENT',
                    'waaz.ui.fedex.notification_event.on_tender' => 'ON_TENDER',
                    'waaz.ui.fedex.notification_event.on_exception' => 'ON_EXCEPTION',
                    'waaz.ui.fedex.notification_event.on_pickup' => 'ON_PICKUP',
                ],
            ])
            ->add('notification_format_type', ChoiceType::class, [
                'label' => 'waaz.ui.fedex_notification_format_type',
                'required' => false,
                'placeholder' => false,
                'choices' => [
                    'waaz.ui.fedex.notification_format.html' => 'HTML',
                    'waaz.ui.fedex.notification_format.text' => 'TEXT',
                ],
            ])
            ->add('notification_locale', TextType::class, [
                'label' => 'waaz.ui.fedex_notification_locale',
                'help' => 'waaz.ui.fedex_notification_locale_help',
                'required' => false,
            ])
            ->add('notification_personal_message', TextareaType::class, [
                'label' => 'waaz.ui.fedex_notification_personal_message',
                'help' => 'waaz.ui.fedex_notification_personal_message_help',
                'required' => false,
                'constraints' => [
                    new Length(['max' => 500, 'groups' => ['bitbag']]),
                ],
            ])
        ;
    }
}
