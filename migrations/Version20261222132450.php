<?php

declare(strict_types=1);

namespace Lares\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Override;

final class Version20261222132450 extends AbstractMigration
{
    #[Override]
    public function getDescription(): string
    {
        return 'Training: athletes, their seasons with races and sessions, and what Garmin says';
    }

    #[Override]
    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE training_activity (athlete CHAR(36) NOT NULL, started_on VARCHAR(10) NOT NULL, started_at VARCHAR(5) DEFAULT NULL, garmin_type VARCHAR(60) NOT NULL, sport VARCHAR(10) NOT NULL, name VARCHAR(200) NOT NULL, race BOOLEAN NOT NULL, minutes DOUBLE PRECISION NOT NULL, km DOUBLE PRECISION DEFAULT NULL, heart_rate INTEGER DEFAULT NULL, training_load DOUBLE PRECISION DEFAULT NULL, id BIGINT NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX training_activity_athlete ON training_activity (athlete, started_on)');
        $this->addSql(
            'CREATE TABLE training_athlete (thresholds CLOB NOT NULL, zones CLOB NOT NULL, person CHAR(36) NOT NULL, PRIMARY KEY (person))',
        );
        $this->addSql(
            'CREATE TABLE training_log (noted_on VARCHAR(10) NOT NULL, note CLOB NOT NULL, id CHAR(36) NOT NULL, season CHAR(36) NOT NULL, PRIMARY KEY (id), CONSTRAINT FK_15811F8CF0E45BA9 FOREIGN KEY (season) REFERENCES training_season (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)',
        );
        $this->addSql('CREATE INDEX training_log_season ON training_log (season)');
        $this->addSql(
            'CREATE TABLE training_race (season CHAR(36) NOT NULL, name VARCHAR(120) NOT NULL, held_on VARCHAR(10) NOT NULL, discipline VARCHAR(10) NOT NULL, distance VARCHAR(40) NOT NULL, location VARCHAR(200) NOT NULL, starts_at VARCHAR(5) DEFAULT NULL, confirmed BOOLEAN NOT NULL, url CLOB NOT NULL, priority VARCHAR(1) NOT NULL, goal_seconds INTEGER DEFAULT NULL, goal CLOB NOT NULL, course CLOB NOT NULL, signed_up BOOLEAN NOT NULL, sign_up_from VARCHAR(10) DEFAULT NULL, garmin_event VARCHAR(60) DEFAULT NULL, result CLOB NOT NULL, notes CLOB NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX training_race_season ON training_race (season)');
        $this->addSql(
            'CREATE TABLE training_season (athlete CHAR(36) NOT NULL, name VARCHAR(40) NOT NULL, starts_on VARCHAR(10) DEFAULT NULL, ends_on VARCHAR(10) DEFAULT NULL, goals CLOB NOT NULL, fits_into CLOB NOT NULL, phases CLOB NOT NULL, weeks CLOB NOT NULL, batches CLOB NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX training_season_athlete ON training_season (athlete)');
        $this->addSql(
            'CREATE TABLE training_session (season CHAR(36) NOT NULL, planned_on VARCHAR(10) NOT NULL, position INTEGER NOT NULL, sport VARCHAR(10) NOT NULL, title VARCHAR(200) NOT NULL, planned_minutes DOUBLE PRECISION DEFAULT NULL, planned_km DOUBLE PRECISION DEFAULT NULL, garmin_workout BIGINT DEFAULT NULL, zwift_workout VARCHAR(200) DEFAULT NULL, zwift_url CLOB NOT NULL, notes CLOB NOT NULL, done_minutes DOUBLE PRECISION DEFAULT NULL, done_km DOUBLE PRECISION DEFAULT NULL, done_heart_rate INTEGER DEFAULT NULL, done_activity BIGINT DEFAULT NULL, skipped BOOLEAN NOT NULL, id CHAR(36) NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX training_session_season ON training_session (season, planned_on)');
        $this->addSql(
            'CREATE TABLE training_weight (kg DOUBLE PRECISION NOT NULL, body_fat DOUBLE PRECISION DEFAULT NULL, source VARCHAR(40) NOT NULL, athlete CHAR(36) NOT NULL, day VARCHAR(10) NOT NULL, PRIMARY KEY (athlete, day))',
        );
        $this->addSql(
            'CREATE TABLE training_wellness (read_at INTEGER NOT NULL, readings CLOB NOT NULL, athlete CHAR(36) NOT NULL, day VARCHAR(10) NOT NULL, PRIMARY KEY (athlete, day))',
        );
        $this->addSql(
            'CREATE TABLE training_workout (athlete CHAR(36) NOT NULL, name VARCHAR(200) NOT NULL, sport VARCHAR(60) NOT NULL, updated VARCHAR(40) NOT NULL, description CLOB NOT NULL, metres DOUBLE PRECISION DEFAULT NULL, seconds DOUBLE PRECISION DEFAULT NULL, pool_metres DOUBLE PRECISION DEFAULT NULL, steps CLOB NOT NULL, missed_since VARCHAR(10) DEFAULT NULL, id BIGINT NOT NULL, PRIMARY KEY (id))',
        );
        $this->addSql('CREATE INDEX training_workout_athlete ON training_workout (athlete)');
    }

    #[Override]
    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE training_activity');
        $this->addSql('DROP TABLE training_athlete');
        $this->addSql('DROP TABLE training_log');
        $this->addSql('DROP TABLE training_race');
        $this->addSql('DROP TABLE training_season');
        $this->addSql('DROP TABLE training_session');
        $this->addSql('DROP TABLE training_weight');
        $this->addSql('DROP TABLE training_wellness');
        $this->addSql('DROP TABLE training_workout');
    }
}
