<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adds request_uri column to form_submission table for IbexaFormBuilderBundle';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE form_submission ADD request_uri VARCHAR(2048) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE form_submission DROP request_uri');
    }
}
