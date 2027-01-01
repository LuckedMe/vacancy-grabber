<?php

declare(strict_types=1);

namespace App\Presentation\Source\Admin;

use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Presentation\Shared\Admin\AbstractAdmin;
use App\Presentation\Shared\AdminTrait\ConfigureAdminFullTrait;
use App\Presentation\Shared\ControllerRequestModifier\StripTagsModifier;
use App\Presentation\User\Admin\Traits\ConfigureFilterAutocompleteUserTrait;
use App\Presentation\User\Admin\Traits\ConfigureFormAutocompleteUserTrait;
use App\Presentation\User\Admin\Traits\ConfigureListFieldUserTrait;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Url;

/**
 * @method Source|null getSubject()
 */
class SourceAdmin extends AbstractAdmin
{
    use ConfigureAdminFullTrait;
    use ConfigureListFieldUserTrait;
    use ConfigureFilterAutocompleteUserTrait;
    use ConfigureFormAutocompleteUserTrait;

    protected function getAccessMapping(): array
    {
        return [
            'grab' => 'GRAB',
        ];
    }

    protected function configureFormOptions(array &$formOptions): void
    {
        $formOptions['constraints'] = [new UniqueEntity(fields: ['user', 'name'], message: 'SOURCE.NAME_TAKEN', errorPath: 'name')];
    }

    protected function configureDefaultFilterValues(array &$filterValues): void
    {
        //        $filterValues['active'] = [
        //            'type'  => null,
        //            'value' => '1',
        //        ];
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        parent::configureRoutes($collection);
        // $collection->remove('delete');
        $collection->add('grab', $this->getRouterIdParameter() . '/grab');
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $this->configureFilterFieldUser($filter);
        $filter
            ->add('grabber', null, ['label' => 'SOURCE_ENTITY.LABEL.GRABBER'])
            ->add('name', null, ['label' => 'SOURCE_ENTITY.LABEL.NAME'])
            ->add('url', null, ['label' => 'SOURCE_ENTITY.LABEL.URL']);

        $this->configureFilterFieldActive($filter);
    }

    protected function configureListFields(ListMapper $list): void
    {
        $this->configureListFieldUser($list, 'user');
        $this->configureListFieldText($list, 'name', 'SOURCE_ENTITY.LABEL.NAME', ['identifier' => true, 'route' => ['name' => 'edit']]);
        $this->configureListFieldUrl($list, 'url', 'SOURCE_ENTITY.LABEL.URL', ['attributes' => ['target' => '_blank'], 'template' => '@source_templates/admin/CRUD/list_url.html.twig']);

        $this->configureListFieldActive($list);
        $this->configureListFieldActions($list, [
            'grab'   => ['template' => '@source_templates/admin/CRUD/list__action_grab.html.twig'],
            'edit'   => [],
            'delete' => [],
        ], [], '100px');
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form->with($this->trans('SOURCE_ENTITY.SECTION.MAIN'));

        $this->configureFormFieldAutocompleteUser($form);

        $this->configureFormFieldActive($form);

        $form
            ->add('grabber', EnumType::class, [
                'label'        => 'SOURCE_ENTITY.LABEL.GRABBER',
                'class'        => SourceGrabber::class,
                'required'     => false,
                'choice_label' => static fn (SourceGrabber $grabber) => $grabber === SourceGrabber::LaravelUkraine
                    ? 'Laravel Ukraine'
                    : $grabber->name,
            ])
            ->add(
                'name',
                TextType::class,
                [
                    'label'       => $this->trans('SOURCE_ENTITY.LABEL.NAME'),
                    'required'    => false,
                    'constraints' => [new NotBlank()],
                ],
            )
            ->add(
                'url',
                TextType::class,
                [
                    'label'       => $this->trans('SOURCE_ENTITY.LABEL.URL'),
                    'required'    => false,
                    'constraints' => [new Url()],
                ],
            )
            ->add(
                'description',
                TextareaType::class,
                [
                    'label'       => $this->trans('SOURCE_ENTITY.LABEL.DESCRIPTION'),
                    'required'    => false,
                    'constraints' => [new Length(max: 5000)],
                    'attr'        => ['rows' => 5],
                ],
            );

        // the web app shows the description as HTML: no tags from here either, as in the API
        $form->get('description')->addModelTransformer(new CallbackTransformer(
            static fn (?string $value) => $value,
            static fn (?string $value) => (new StripTagsModifier())->modify($value),
        ));

        $form->end();
    }
}
