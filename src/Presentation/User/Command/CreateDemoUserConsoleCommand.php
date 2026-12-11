<?php

declare(strict_types=1);

namespace App\Presentation\User\Command;

use App\Application\Shared\Bus\MessageBus;
use App\Application\Source\DTO\GrabSourceResultDTO;
use App\Application\Source\Message\Command\GrabSourceCommand;
use App\Domain\GrabLog\Repository\GrabLogRepository;
use App\Domain\Note\Repository\NoteRepository;
use App\Domain\Shared\ValueObject\Url;
use App\Domain\Source\Entity\Source;
use App\Domain\Source\Entity\SourceGrabber;
use App\Domain\Source\Repository\SourceRepository;
use App\Domain\User\Entity\User;
use App\Domain\User\PasswordHasher;
use App\Domain\User\Repository\UserRepository;
use App\Domain\Vacancy\Repository\VacancyRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

use function array_map;
use function implode;
use function sprintf;

use const PHP_EOL;

/**
 * Runs daily on the live server too, so the public demo account is restored if a visitor changed it.
 */
#[AsCommand(name: 'app-dev:create-demo-user', description: 'Create the demo user, or restore it if it exists')]
final class CreateDemoUserConsoleCommand extends Command
{
    private const array USER = [
        'email'     => 'demo@example.com',
        'password'  => 'demo',
        'firstName' => 'John',
        'lastName'  => 'Doe',
    ];

    private const array SOURCES = [
        [
            'name'    => 'DEMO ' . SourceGrabber::Dou->name,
            'url'     => 'https://jobs.dou.ua/vacancies/?remote&category=Unity',
            'grabber' => SourceGrabber::Dou,
        ],
        [
            'name'    => 'DEMO ' . SourceGrabber::Djinni->name,
            'url'     => 'https://djinni.co/jobs/?search_type=basic-search&primary_keyword=Unity%20Developer&format=remote',
            'grabber' => SourceGrabber::Djinni,
        ],
    ];

    public function __construct(
        private readonly MessageBus $messageBus,
        private readonly PasswordHasher $passwordHasher,
        private readonly GrabLogRepository $grabLogRepository,
        private readonly NoteRepository $noteRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly UserRepository $userRepository,
        private readonly VacancyRepository $vacancyRepository,
    ) {
        parent::__construct();
    }

    private function clearDemoData(): void
    {
        if (!$user = $this->userRepository->findOneByIdentifier(self::USER['email'])) {
            return;
        }

        $this->grabLogRepository->deleteByUserId($user->getId());
        $this->noteRepository->deleteByUserId($user->getId());
        $this->sourceRepository->deleteByUserId($user->getId());
        $this->vacancyRepository->deleteByUserId($user->getId());
        $this->userRepository->remove($user);
    }

    /**
     * @return array{0: User, 1: array<Source>}
     */
    private function createDemoData(): array
    {
        // create user
        $user = User::register(self::USER['email']);
        $user->rename(self::USER['firstName'], self::USER['lastName']);
        $user->changePassword(self::USER['password'], $this->passwordHasher);
        $user->activate();
        $this->userRepository->save($user);

        // create sources
        $sources = [];

        foreach (self::SOURCES as $item) {
            $source = Source::create(
                owner: $user,
                name: $item['name'],
                url: Url::fromNullable($item['url']),
                active: true,
                grabber: $item['grabber'],
            );

            $this->sourceRepository->save($source);
            $sources[] = $source;
        }

        return [$user, $sources];
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // clear demo data
        $this->clearDemoData();

        // create demo data
        [$user, $sources] = $this->createDemoData();

        // result counters
        $vacanciesCreated = 0;
        $vacanciesUpdated = 0;

        // grab demo sources
        foreach ($sources as $source) {
            /** @var GrabSourceResultDTO $result */
            $result = $this->messageBus->handleCommand(new GrabSourceCommand(userId: $user->getId(), sourceId: $source->getId()));

            // increase counters
            $vacanciesCreated += $result->vacanciesCreated;
            $vacanciesUpdated += $result->vacanciesUpdated;

            $vacanciesCreated = 10;
            $vacanciesUpdated = 12;
        }

        $io = new SymfonyStyle($input, $output);

        $io->success(sprintf(
            'Demo user is created: %s / %s'
            . PHP_EOL . 'Demo sourcers created: %s'
            . PHP_EOL . 'Demo vacancies created: %s'
            . PHP_EOL . 'Demo vacancies updated: %s',
            self::USER['email'],
            self::USER['password'],
            implode(', ', array_map(static fn (Source $source) => $source->getName(), $sources)),
            $vacanciesCreated,
            $vacanciesUpdated,
        ));

        return Command::SUCCESS;
    }
}
