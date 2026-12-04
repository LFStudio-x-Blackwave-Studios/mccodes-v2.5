-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 06, 2026 at 01:45 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `editmcc`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `a_text` text NOT NULL,
  `a_time` int(11) NOT NULL DEFAULT 0,
  `poster` varchar(255) NOT NULL DEFAULT '',
  `legend` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `appID` int(11) NOT NULL,
  `appUSER` int(11) NOT NULL DEFAULT 0,
  `appGANG` int(11) NOT NULL DEFAULT 0,
  `appTEXT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attacklogs`
--

CREATE TABLE `attacklogs` (
  `log_id` int(11) NOT NULL,
  `attacker` int(11) NOT NULL DEFAULT 0,
  `attacked` int(11) NOT NULL DEFAULT 0,
  `result` enum('won','lost') NOT NULL DEFAULT 'won',
  `time` int(11) NOT NULL DEFAULT 0,
  `stole` int(11) NOT NULL DEFAULT 0,
  `attacklog` longtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bankxferlogs`
--

CREATE TABLE `bankxferlogs` (
  `cxID` int(11) NOT NULL,
  `cxFROM` int(11) NOT NULL DEFAULT 0,
  `cxTO` int(11) NOT NULL DEFAULT 0,
  `cxAMOUNT` int(11) NOT NULL DEFAULT 0,
  `cxTIME` int(11) NOT NULL DEFAULT 0,
  `cxFROMIP` varchar(15) NOT NULL DEFAULT '127.0.0.1',
  `cxTOIP` varchar(15) NOT NULL DEFAULT '127.0.0.1',
  `cxBANK` enum('bank','cyber') NOT NULL DEFAULT 'bank'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blacklist`
--

CREATE TABLE `blacklist` (
  `bl_ID` int(11) NOT NULL,
  `bl_ADDER` int(11) NOT NULL DEFAULT 0,
  `bl_ADDED` int(11) NOT NULL DEFAULT 0,
  `bl_COMMENT` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cashxferlogs`
--

CREATE TABLE `cashxferlogs` (
  `cxID` int(11) NOT NULL,
  `cxFROM` int(11) NOT NULL DEFAULT 0,
  `cxTO` int(11) NOT NULL DEFAULT 0,
  `cxAMOUNT` int(11) NOT NULL DEFAULT 0,
  `cxTIME` int(11) NOT NULL DEFAULT 0,
  `cxFROMIP` varchar(15) NOT NULL DEFAULT '127.0.0.1',
  `cxTOIP` varchar(15) NOT NULL DEFAULT '127.0.0.1'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `challengebots`
--

CREATE TABLE `challengebots` (
  `cb_npcid` int(11) NOT NULL DEFAULT 0,
  `cb_money` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `challengesbeaten`
--

CREATE TABLE `challengesbeaten` (
  `userid` int(11) NOT NULL DEFAULT 0,
  `npcid` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cities`
--

CREATE TABLE `cities` (
  `cityid` int(11) NOT NULL,
  `cityname` varchar(255) NOT NULL DEFAULT '',
  `citydesc` longtext NOT NULL,
  `cityminlevel` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cities`
--

INSERT INTO `cities` (`cityid`, `cityname`, `citydesc`, `cityminlevel`) VALUES
(1, 'Default City', 'A standard city added to start you off', 1);

-- --------------------------------------------------------

--
-- Table structure for table `contactlist`
--

CREATE TABLE `contactlist` (
  `cl_ID` int(11) NOT NULL,
  `cl_ADDER` int(11) NOT NULL DEFAULT 0,
  `cl_ADDED` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `crID` int(11) NOT NULL,
  `crNAME` varchar(255) NOT NULL DEFAULT '',
  `crDESC` text NOT NULL,
  `crCOST` int(11) NOT NULL DEFAULT 0,
  `crENERGY` int(11) NOT NULL DEFAULT 0,
  `crDAYS` int(11) NOT NULL DEFAULT 0,
  `crSTR` int(11) NOT NULL DEFAULT 0,
  `crGUARD` int(11) NOT NULL DEFAULT 0,
  `crLABOUR` int(11) NOT NULL DEFAULT 0,
  `crAGIL` int(11) NOT NULL DEFAULT 0,
  `crIQ` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coursesdone`
--

CREATE TABLE `coursesdone` (
  `userid` int(11) NOT NULL DEFAULT 0,
  `courseid` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crimegroups`
--

CREATE TABLE `crimegroups` (
  `cgID` int(11) NOT NULL,
  `cgNAME` varchar(255) NOT NULL DEFAULT '',
  `cgORDER` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crimes`
--

CREATE TABLE `crimes` (
  `crimeID` int(11) NOT NULL,
  `crimeNAME` varchar(255) NOT NULL DEFAULT '',
  `crimeBRAVE` int(11) NOT NULL DEFAULT 0,
  `crimePERCFORM` text NOT NULL,
  `crimeSUCCESSMUNY` int(11) NOT NULL DEFAULT 0,
  `crimeSUCCESSCRYS` int(11) NOT NULL DEFAULT 0,
  `crimeSUCCESSITEM` int(11) NOT NULL DEFAULT 0,
  `crimeGROUP` int(11) NOT NULL DEFAULT 0,
  `crimeITEXT` text NOT NULL,
  `crimeSTEXT` text NOT NULL,
  `crimeFTEXT` text NOT NULL,
  `crimeJTEXT` text NOT NULL,
  `crimeJAILTIME` int(10) NOT NULL DEFAULT 0,
  `crimeJREASON` varchar(255) NOT NULL DEFAULT '',
  `crimeXP` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cron_times`
--

CREATE TABLE `cron_times` (
  `id` int(11) NOT NULL,
  `name` varchar(32) NOT NULL,
  `last_run` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cron_times`
--

INSERT INTO `cron_times` (`id`, `name`, `last_run`) VALUES
(1, 'minute-1', '2026-11-05 16:19:00'),
(2, 'minute-5', '2026-11-05 16:15:00'),
(3, 'hour-1', '2026-11-05 16:00:00'),
(4, 'day-1', '2026-11-05 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `crystalmarket`
--

CREATE TABLE `crystalmarket` (
  `cmID` int(11) NOT NULL,
  `cmQTY` int(11) NOT NULL DEFAULT 0,
  `cmADDER` int(11) NOT NULL DEFAULT 0,
  `cmPRICE` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `crystalxferlogs`
--

CREATE TABLE `crystalxferlogs` (
  `cxID` int(11) NOT NULL,
  `cxFROM` int(11) NOT NULL DEFAULT 0,
  `cxTO` int(11) NOT NULL DEFAULT 0,
  `cxAMOUNT` int(11) NOT NULL DEFAULT 0,
  `cxTIME` int(11) NOT NULL DEFAULT 0,
  `cxFROMIP` varchar(15) NOT NULL DEFAULT '127.0.0.1',
  `cxTOIP` varchar(15) NOT NULL DEFAULT '127.0.0.1'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dps_accepted`
--

CREATE TABLE `dps_accepted` (
  `dpID` int(11) NOT NULL,
  `dpBUYER` int(11) NOT NULL DEFAULT 0,
  `dpFOR` int(11) NOT NULL DEFAULT 0,
  `dpTYPE` varchar(255) NOT NULL DEFAULT '',
  `dpTIME` int(11) NOT NULL DEFAULT 0,
  `dpTXN` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `evID` int(11) NOT NULL,
  `evUSER` int(11) NOT NULL DEFAULT 0,
  `evTIME` int(11) NOT NULL DEFAULT 0,
  `evREAD` int(11) NOT NULL DEFAULT 0,
  `evTEXT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fedjail`
--

CREATE TABLE `fedjail` (
  `fed_id` int(11) NOT NULL,
  `fed_userid` int(11) NOT NULL DEFAULT 0,
  `fed_days` int(11) NOT NULL DEFAULT 0,
  `fed_jailedby` int(11) NOT NULL DEFAULT 0,
  `fed_reason` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `forum_forums`
--

CREATE TABLE `forum_forums` (
  `ff_id` int(11) NOT NULL,
  `ff_name` varchar(255) NOT NULL DEFAULT '',
  `ff_desc` varchar(255) NOT NULL DEFAULT '',
  `ff_posts` int(11) NOT NULL DEFAULT 0,
  `ff_topics` int(11) NOT NULL DEFAULT 0,
  `ff_lp_time` int(11) NOT NULL DEFAULT 0,
  `ff_lp_poster_id` int(11) NOT NULL DEFAULT 0,
  `ff_lp_poster_name` text NOT NULL,
  `ff_lp_t_id` int(11) NOT NULL DEFAULT 0,
  `ff_lp_t_name` varchar(255) NOT NULL DEFAULT '',
  `ff_auth` enum('public','gang','staff') NOT NULL DEFAULT 'public',
  `ff_owner` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `forum_posts`
--

CREATE TABLE `forum_posts` (
  `fp_id` int(11) NOT NULL,
  `fp_topic_id` int(11) NOT NULL DEFAULT 0,
  `fp_forum_id` int(11) NOT NULL DEFAULT 0,
  `fp_poster_id` int(11) NOT NULL DEFAULT 0,
  `fp_poster_name` text NOT NULL,
  `fp_time` int(11) NOT NULL DEFAULT 0,
  `fp_subject` varchar(255) NOT NULL DEFAULT '',
  `fp_text` text NOT NULL,
  `fp_editor_id` int(11) NOT NULL DEFAULT 0,
  `fp_editor_name` text NOT NULL,
  `fp_editor_time` int(11) NOT NULL DEFAULT 0,
  `fp_edit_count` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `forum_topics`
--

CREATE TABLE `forum_topics` (
  `ft_id` int(11) NOT NULL,
  `ft_forum_id` int(11) NOT NULL DEFAULT 0,
  `ft_name` varchar(150) NOT NULL DEFAULT '',
  `ft_desc` varchar(255) NOT NULL DEFAULT '',
  `ft_posts` int(11) NOT NULL DEFAULT 0,
  `ft_owner_id` int(11) NOT NULL DEFAULT 0,
  `ft_owner_name` text NOT NULL,
  `ft_start_time` int(11) NOT NULL DEFAULT 0,
  `ft_last_id` int(11) NOT NULL DEFAULT 0,
  `ft_last_name` text NOT NULL,
  `ft_last_time` int(11) NOT NULL DEFAULT 0,
  `ft_pinned` tinyint(4) NOT NULL DEFAULT 0,
  `ft_locked` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `friendslist`
--

CREATE TABLE `friendslist` (
  `fl_ID` int(11) NOT NULL,
  `fl_ADDER` int(11) NOT NULL DEFAULT 0,
  `fl_ADDED` int(11) NOT NULL DEFAULT 0,
  `fl_COMMENT` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gangevents`
--

CREATE TABLE `gangevents` (
  `gevID` int(11) NOT NULL,
  `gevGANG` int(11) NOT NULL DEFAULT 0,
  `gevTIME` int(11) NOT NULL DEFAULT 0,
  `gevTEXT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gangs`
--

CREATE TABLE `gangs` (
  `gangID` int(11) NOT NULL,
  `gangNAME` varchar(255) NOT NULL DEFAULT '',
  `gangDESC` text NOT NULL,
  `gangPREF` varchar(12) NOT NULL DEFAULT '',
  `gangSUFF` varchar(12) NOT NULL DEFAULT '',
  `gangMONEY` int(11) NOT NULL DEFAULT 0,
  `gangCRYSTALS` int(11) NOT NULL DEFAULT 0,
  `gangRESPECT` int(11) NOT NULL DEFAULT 0,
  `gangPRESIDENT` int(11) NOT NULL DEFAULT 0,
  `gangVICEPRES` int(11) NOT NULL DEFAULT 0,
  `gangCAPACITY` int(11) NOT NULL DEFAULT 0,
  `gangCRIME` int(11) NOT NULL DEFAULT 0,
  `gangCHOURS` int(11) NOT NULL DEFAULT 0,
  `gangAMENT` longtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gangwars`
--

CREATE TABLE `gangwars` (
  `warID` int(11) NOT NULL,
  `warDECLARER` int(11) NOT NULL DEFAULT 0,
  `warDECLARED` int(11) NOT NULL DEFAULT 0,
  `warTIME` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `houses`
--

CREATE TABLE `houses` (
  `hID` int(11) NOT NULL,
  `hNAME` varchar(255) NOT NULL DEFAULT '',
  `hPRICE` int(11) NOT NULL DEFAULT 0,
  `hWILL` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `houses`
--

INSERT INTO `houses` (`hID`, `hNAME`, `hPRICE`, `hWILL`) VALUES
(1, 'Default House', 0, 100),
(2, 'New House', 1000, 50);

-- --------------------------------------------------------

--
-- Table structure for table `imagelog`
-- (was only in upgrade/imagelog.sql; staff.php reads it on every staff home load)
--

CREATE TABLE `imagelog` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user` int(11) NOT NULL DEFAULT 0,
  `time` int(11) NOT NULL DEFAULT 0,
  `action` varchar(255) NOT NULL DEFAULT '',
  `ip` varchar(15) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
-- (failed log-ins, for the throttle in authenticate.php; limits are the
-- login_max_ip and login_max_account settings, per 15 minutes)
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `login_name` varchar(255) NOT NULL DEFAULT '',
  `attempt_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ip_time` (`ip`, `attempt_time`),
  KEY `login_time` (`login_name`(191), `attempt_time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imarketaddlogs`
--

CREATE TABLE `imarketaddlogs` (
  `imaID` int(11) NOT NULL,
  `imaITEM` int(11) NOT NULL DEFAULT 0,
  `imaPRICE` int(11) NOT NULL DEFAULT 0,
  `imaINVID` int(11) NOT NULL DEFAULT 0,
  `imaADDER` int(11) NOT NULL DEFAULT 0,
  `imaTIME` int(11) NOT NULL DEFAULT 0,
  `imaCONTENT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imbuylogs`
--

CREATE TABLE `imbuylogs` (
  `imbID` int(11) NOT NULL,
  `imbITEM` int(11) NOT NULL DEFAULT 0,
  `imbADDER` int(11) NOT NULL DEFAULT 0,
  `imbBUYER` int(11) NOT NULL DEFAULT 0,
  `imbPRICE` int(11) NOT NULL DEFAULT 0,
  `imbIMID` int(11) NOT NULL DEFAULT 0,
  `imbINVID` int(11) NOT NULL DEFAULT 0,
  `imbTIME` int(11) NOT NULL DEFAULT 0,
  `imbCONTENT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `imremovelogs`
--

CREATE TABLE `imremovelogs` (
  `imrID` int(11) NOT NULL,
  `imrITEM` int(11) NOT NULL DEFAULT 0,
  `imrADDER` int(11) NOT NULL DEFAULT 0,
  `imrREMOVER` int(11) NOT NULL DEFAULT 0,
  `imrIMID` int(11) NOT NULL DEFAULT 0,
  `imrINVID` int(11) NOT NULL DEFAULT 0,
  `imrTIME` int(11) NOT NULL DEFAULT 0,
  `imrCONTENT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `inv_id` int(11) NOT NULL,
  `inv_itemid` int(11) NOT NULL DEFAULT 0,
  `inv_userid` int(11) NOT NULL DEFAULT 0,
  `inv_qty` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `itembuylogs`
--

CREATE TABLE `itembuylogs` (
  `ibID` int(11) NOT NULL,
  `ibUSER` int(11) NOT NULL DEFAULT 0,
  `ibITEM` int(11) NOT NULL DEFAULT 0,
  `ibTOTALPRICE` int(11) NOT NULL DEFAULT 0,
  `ibQTY` int(11) NOT NULL DEFAULT 0,
  `ibTIME` int(11) NOT NULL DEFAULT 0,
  `ibCONTENT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `itemmarket`
--

CREATE TABLE `itemmarket` (
  `imID` int(11) NOT NULL,
  `imITEM` int(11) NOT NULL DEFAULT 0,
  `imADDER` int(11) NOT NULL DEFAULT 0,
  `imPRICE` int(11) NOT NULL DEFAULT 0,
  `imCURRENCY` enum('money','crystals') NOT NULL DEFAULT 'money',
  `imQTY` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `itmid` int(11) NOT NULL,
  `itmtype` int(11) NOT NULL DEFAULT 0,
  `itmname` varchar(255) NOT NULL DEFAULT '',
  `itmdesc` text NOT NULL,
  `itmbuyprice` int(11) NOT NULL DEFAULT 0,
  `itmsellprice` int(11) NOT NULL DEFAULT 0,
  `itmbuyable` int(11) NOT NULL DEFAULT 0,
  `effect1_on` tinyint(4) NOT NULL DEFAULT 0,
  `effect1` text NOT NULL,
  `effect2_on` tinyint(4) NOT NULL DEFAULT 0,
  `effect2` text NOT NULL,
  `effect3_on` tinyint(4) NOT NULL DEFAULT 0,
  `effect3` text NOT NULL,
  `weapon` int(11) NOT NULL DEFAULT 0,
  `armor` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `itemselllogs`
--

CREATE TABLE `itemselllogs` (
  `isID` int(11) NOT NULL,
  `isUSER` int(11) NOT NULL DEFAULT 0,
  `isITEM` int(11) NOT NULL DEFAULT 0,
  `isTOTALPRICE` int(11) NOT NULL DEFAULT 0,
  `isQTY` int(11) NOT NULL DEFAULT 0,
  `isTIME` int(11) NOT NULL DEFAULT 0,
  `isCONTENT` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `itemtypes`
--

CREATE TABLE `itemtypes` (
  `itmtypeid` int(11) NOT NULL,
  `itmtypename` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `itemxferlogs`
--

CREATE TABLE `itemxferlogs` (
  `ixID` int(11) NOT NULL,
  `ixFROM` int(11) NOT NULL DEFAULT 0,
  `ixTO` int(11) NOT NULL DEFAULT 0,
  `ixITEM` int(11) NOT NULL DEFAULT 0,
  `ixQTY` int(11) NOT NULL DEFAULT 0,
  `ixTIME` int(11) NOT NULL DEFAULT 0,
  `ixFROMIP` varchar(255) NOT NULL DEFAULT '',
  `ixTOIP` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jaillogs`
--

CREATE TABLE `jaillogs` (
  `jaID` int(11) NOT NULL,
  `jaJAILER` int(11) NOT NULL DEFAULT 0,
  `jaJAILED` int(11) NOT NULL DEFAULT 0,
  `jaDAYS` int(11) NOT NULL DEFAULT 0,
  `jaREASON` longtext NOT NULL,
  `jaTIME` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobranks`
--

CREATE TABLE `jobranks` (
  `jrID` int(11) NOT NULL,
  `jrNAME` varchar(255) NOT NULL DEFAULT '',
  `jrJOB` int(11) NOT NULL DEFAULT 0,
  `jrPAY` int(11) NOT NULL DEFAULT 0,
  `jrIQG` int(11) NOT NULL DEFAULT 0,
  `jrLABOURG` int(11) NOT NULL DEFAULT 0,
  `jrSTRG` int(11) NOT NULL DEFAULT 0,
  `jrIQN` int(11) NOT NULL DEFAULT 0,
  `jrLABOURN` int(11) NOT NULL DEFAULT 0,
  `jrSTRN` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `jID` int(11) NOT NULL,
  `jNAME` varchar(255) NOT NULL DEFAULT '',
  `jFIRST` int(11) NOT NULL DEFAULT 0,
  `jDESC` varchar(255) NOT NULL DEFAULT '',
  `jOWNER` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs_cron_fails`
--

CREATE TABLE `logs_cron_fails` (
  `id` int(11) NOT NULL,
  `cron` varchar(32) NOT NULL DEFAULT '',
  `method` varchar(32) NOT NULL DEFAULT '',
  `message` text DEFAULT NULL,
  `time_started` timestamp NULL DEFAULT NULL,
  `time_finished` timestamp NULL DEFAULT NULL,
  `time_logged` timestamp NOT NULL DEFAULT current_timestamp(),
  `handled` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs_cron_runtimes`
--

CREATE TABLE `logs_cron_runtimes` (
  `id` int(11) NOT NULL,
  `cron` varchar(32) NOT NULL DEFAULT '',
  `time_started` timestamp NULL DEFAULT NULL,
  `time_finished` timestamp NULL DEFAULT NULL,
  `time_logged` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_cnt` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mail`
--

CREATE TABLE `mail` (
  `mail_id` int(11) NOT NULL,
  `mail_read` int(11) NOT NULL DEFAULT 0,
  `mail_from` int(11) NOT NULL DEFAULT 0,
  `mail_to` int(11) NOT NULL DEFAULT 0,
  `mail_time` int(11) NOT NULL DEFAULT 0,
  `mail_subject` varchar(255) NOT NULL DEFAULT '',
  `mail_text` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `oclogs`
--

CREATE TABLE `oclogs` (
  `oclID` int(11) NOT NULL,
  `oclOC` int(11) NOT NULL DEFAULT 0,
  `oclGANG` int(11) NOT NULL DEFAULT 0,
  `oclLOG` text NOT NULL,
  `oclRESULT` enum('success','failure') NOT NULL DEFAULT 'success',
  `oclMONEY` int(11) NOT NULL DEFAULT 0,
  `ocCRIMEN` varchar(255) NOT NULL DEFAULT '',
  `ocTIME` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orgcrimes`
--

CREATE TABLE `orgcrimes` (
  `ocID` int(11) NOT NULL,
  `ocNAME` varchar(255) NOT NULL DEFAULT '',
  `ocUSERS` int(11) NOT NULL DEFAULT 0,
  `ocSTARTTEXT` text NOT NULL,
  `ocSUCCTEXT` text NOT NULL,
  `ocFAILTEXT` text NOT NULL,
  `ocMINMONEY` int(11) NOT NULL DEFAULT 0,
  `ocMAXMONEY` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `papercontent`
--

CREATE TABLE `papercontent` (
  `content` longtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `papercontent`
--

INSERT INTO `papercontent` (`content`) VALUES
('Here you can put game news, or prehaps an update log.');

-- --------------------------------------------------------

--
-- Table structure for table `polls`
--

CREATE TABLE `polls` (
  `id` int(11) NOT NULL,
  `active` enum('0','1') NOT NULL DEFAULT '0',
  `question` varchar(255) NOT NULL DEFAULT '',
  `choice1` varchar(255) NOT NULL DEFAULT '',
  `choice2` varchar(255) NOT NULL DEFAULT '',
  `choice3` varchar(255) NOT NULL DEFAULT '',
  `choice4` varchar(255) NOT NULL DEFAULT '',
  `choice5` varchar(255) NOT NULL DEFAULT '',
  `choice6` varchar(255) NOT NULL DEFAULT '',
  `choice7` varchar(255) NOT NULL DEFAULT '',
  `choice8` varchar(255) NOT NULL DEFAULT '',
  `choice9` varchar(255) NOT NULL DEFAULT '',
  `choice10` varchar(255) NOT NULL DEFAULT '',
  `voted1` int(11) NOT NULL DEFAULT 0,
  `voted2` int(11) NOT NULL DEFAULT 0,
  `voted3` int(11) NOT NULL DEFAULT 0,
  `voted4` int(11) NOT NULL DEFAULT 0,
  `voted5` int(11) NOT NULL DEFAULT 0,
  `voted6` int(11) NOT NULL DEFAULT 0,
  `voted7` int(11) NOT NULL DEFAULT 0,
  `voted8` int(11) NOT NULL DEFAULT 0,
  `voted9` int(11) NOT NULL DEFAULT 0,
  `voted10` int(11) NOT NULL DEFAULT 0,
  `votes` int(11) NOT NULL DEFAULT 0,
  `winner` int(11) NOT NULL DEFAULT 0,
  `hidden` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `preports`
--

CREATE TABLE `preports` (
  `prID` int(11) NOT NULL,
  `prREPORTER` int(11) NOT NULL DEFAULT 0,
  `prREPORTED` int(11) NOT NULL DEFAULT 0,
  `prTEXT` longtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referals`
--

CREATE TABLE `referals` (
  `refID` int(11) NOT NULL,
  `refREFER` int(11) NOT NULL DEFAULT 0,
  `refREFED` int(11) NOT NULL DEFAULT 0,
  `refTIME` int(11) NOT NULL DEFAULT 0,
  `refREFERIP` varchar(15) NOT NULL DEFAULT '127.0.0.1',
  `refREFEDIP` varchar(15) NOT NULL DEFAULT '127.0.0.1'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `conf_id` int(11) NOT NULL,
  `conf_name` varchar(255) NOT NULL DEFAULT '',
  `conf_value` text NOT NULL,
  `data_type` varchar(16) NOT NULL DEFAULT 'string'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`conf_id`, `conf_name`, `conf_value`, `data_type`) VALUES
(1, 'validate_period', '15', 'string'),
(2, 'validate_on', '0', 'int'),
(3, 'regcap_on', '0', 'int'),
(4, 'hospital_count', '0', 'int'),
(5, 'jail_count', '0', 'int'),
(6, 'sendcrys_on', '1', 'int'),
(7, 'sendbank_on', '1', 'int'),
(8, 'ct_refillprice', '12', 'int'),
(9, 'ct_iqpercrys', '5', 'int'),
(10, 'ct_moneypercrys', '200', 'int'),
(11, 'staff_pad', 'Here you can store notes for all staff to see.', 'string'),
(12, 'willp_item', '0', 'int'),
(13, 'jquery_location', 'js/jquery-1.7.1.min.js', 'string'),
(14, 'use_timestamps_over_crons', '1', 'int'),
(15, 'login_max_ip', '30', 'int'),
(16, 'login_max_account', '10', 'int'),
(17, 'demo_ip_limit', '3', 'int'),
(18, 'client_ip_header', '', 'string'),
(19, 'site_url', '', 'string');

-- --------------------------------------------------------

--
-- Table structure for table `shopitems`
--

CREATE TABLE `shopitems` (
  `sitemID` int(11) NOT NULL,
  `sitemSHOP` int(11) NOT NULL DEFAULT 0,
  `sitemITEMID` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shops`
--

CREATE TABLE `shops` (
  `shopID` int(11) NOT NULL,
  `shopLOCATION` int(11) NOT NULL DEFAULT 0,
  `shopNAME` varchar(255) NOT NULL DEFAULT '',
  `shopDESCRIPTION` text NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stafflog`
--

CREATE TABLE `stafflog` (
  `id` int(11) NOT NULL,
  `user` int(11) NOT NULL DEFAULT 0,
  `time` int(11) NOT NULL DEFAULT 0,
  `action` varchar(255) NOT NULL DEFAULT '',
  `ip` varchar(15) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staffnotelogs`
--

CREATE TABLE `staffnotelogs` (
  `snID` int(11) NOT NULL,
  `snCHANGER` int(11) NOT NULL DEFAULT 0,
  `snCHANGED` int(11) NOT NULL DEFAULT 0,
  `snTIME` int(11) NOT NULL DEFAULT 0,
  `snOLD` longtext NOT NULL,
  `snNEW` longtext NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff_roles`
--

CREATE TABLE `staff_roles` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL DEFAULT '',
  `administrator` tinyint(1) NOT NULL DEFAULT 0,
  `credit_all_users` tinyint(1) NOT NULL DEFAULT 0,
  `credit_item` tinyint(1) NOT NULL DEFAULT 0,
  `credit_user` tinyint(1) NOT NULL DEFAULT 0,
  `edit_newspaper` tinyint(1) NOT NULL DEFAULT 0,
  `manage_challenge_bots` tinyint(1) NOT NULL DEFAULT 0,
  `manage_cities` tinyint(1) NOT NULL DEFAULT 0,
  `manage_courses` tinyint(1) NOT NULL DEFAULT 0,
  `manage_crimes` tinyint(1) NOT NULL DEFAULT 0,
  `manage_donator_packs` tinyint(1) NOT NULL DEFAULT 0,
  `manage_forums` tinyint(1) NOT NULL DEFAULT 0,
  `manage_gangs` tinyint(1) NOT NULL DEFAULT 0,
  `manage_houses` tinyint(1) NOT NULL DEFAULT 0,
  `manage_items` tinyint(1) NOT NULL DEFAULT 0,
  `manage_jobs` tinyint(1) NOT NULL DEFAULT 0,
  `manage_player_reports` tinyint(1) NOT NULL DEFAULT 0,
  `manage_polls` tinyint(1) NOT NULL DEFAULT 0,
  `manage_punishments` tinyint(1) NOT NULL DEFAULT 0,
  `manage_roles` tinyint(1) NOT NULL DEFAULT 0,
  `manage_shops` tinyint(1) NOT NULL DEFAULT 0,
  `manage_staff` tinyint(1) NOT NULL DEFAULT 0,
  `manage_users` tinyint(1) NOT NULL DEFAULT 0,
  `mass_mail` tinyint(1) NOT NULL DEFAULT 0,
  `use_staff_forums` tinyint(1) NOT NULL DEFAULT 0,
  `view_logs` tinyint(1) NOT NULL DEFAULT 0,
  `view_user_inventory` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_roles`
--

INSERT INTO `staff_roles` (`id`, `name`, `administrator`, `credit_all_users`, `credit_item`, `credit_user`, `edit_newspaper`, `manage_challenge_bots`, `manage_cities`, `manage_courses`, `manage_crimes`, `manage_donator_packs`, `manage_forums`, `manage_gangs`, `manage_houses`, `manage_items`, `manage_jobs`, `manage_player_reports`, `manage_polls`, `manage_punishments`, `manage_roles`, `manage_shops`, `manage_staff`, `manage_users`, `mass_mail`, `use_staff_forums`, `view_logs`, `view_user_inventory`) VALUES
(1, 'Administrator', 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0),
(2, 'Secretary', 0, 0, 1, 1, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 1, 0, 1, 0, 0, 0, 0, 0, 1, 1, 1),
(3, 'Assistant', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 1, 1, 0),
(4, 'Helper', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `surrenders`
--

CREATE TABLE `surrenders` (
  `surID` int(11) NOT NULL,
  `surWAR` int(11) NOT NULL DEFAULT 0,
  `surWHO` int(11) NOT NULL DEFAULT 0,
  `surTO` int(11) NOT NULL DEFAULT 0,
  `surMSG` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `s_areas`
--

CREATE TABLE `s_areas` (
  `id` int(10) UNSIGNED NOT NULL,
  `url` varchar(40) NOT NULL,
  `display` varchar(128) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `level` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `description` text NOT NULL,
  `Locked` enum('Locked','Unlocked') NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `s_outcomes`
--

CREATE TABLE `s_outcomes` (
  `id` int(10) UNSIGNED NOT NULL,
  `area` varchar(40) NOT NULL,
  `chance` int(3) UNSIGNED NOT NULL DEFAULT 1000,
  `type` enum('good','bad','neutral','npc','keycode') NOT NULL DEFAULT 'neutral',
  `outcome` text NOT NULL,
  `sqlsyntax` text NOT NULL,
  `attack` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `theme`
--

CREATE TABLE `theme` (
  `ThemeID` int(11) NOT NULL,
  `ThemeTITLE` varchar(255) NOT NULL DEFAULT '',
  `ThemeDATA` varchar(255) NOT NULL DEFAULT 'orig.css',
  `ThemeLOCK` enum('Yes','No') NOT NULL DEFAULT 'Yes',
  `FolderName` varchar(20) NOT NULL,
  `PrevName` varchar(50) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `theme`
--

INSERT INTO `theme` (`ThemeID`, `ThemeTITLE`, `ThemeDATA`, `ThemeLOCK`, `FolderName`, `PrevName`) VALUES
(8, 'Default Theme', 'Default', 'No', 'Default', 'Default'),
(9, 'Dark Theme', 'Dark', 'No', 'Dark', 'Dark');

-- --------------------------------------------------------

--
-- Table structure for table `unjaillogs`
--

CREATE TABLE `unjaillogs` (
  `ujaID` int(11) NOT NULL,
  `ujaJAILER` int(11) NOT NULL DEFAULT 0,
  `ujaJAILED` int(11) NOT NULL DEFAULT 0,
  `ujaTIME` int(11) NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userid` int(11) NOT NULL,
  `username` varchar(255) NOT NULL DEFAULT '',
  `userpass` varchar(255) NOT NULL DEFAULT '',
  `level` int(11) NOT NULL DEFAULT 0,
  `exp` decimal(11,4) NOT NULL DEFAULT 0.0000,
  `money` int(11) NOT NULL DEFAULT 0,
  `crystals` int(11) NOT NULL DEFAULT 0,
  `laston` int(11) NOT NULL DEFAULT 0,
  `lastip` varchar(255) NOT NULL DEFAULT '',
  `job` int(11) NOT NULL DEFAULT 0,
  `energy` int(11) NOT NULL DEFAULT 0,
  `will` int(11) NOT NULL DEFAULT 0,
  `maxwill` int(11) NOT NULL DEFAULT 0,
  `brave` int(11) NOT NULL DEFAULT 0,
  `maxbrave` int(11) NOT NULL DEFAULT 0,
  `maxenergy` int(11) NOT NULL DEFAULT 0,
  `hp` int(11) NOT NULL DEFAULT 0,
  `maxhp` int(11) NOT NULL DEFAULT 0,
  `lastrest_life` int(11) NOT NULL DEFAULT 0,
  `lastrest_other` int(11) NOT NULL DEFAULT 0,
  `location` int(11) NOT NULL DEFAULT 0,
  `hospital` int(11) NOT NULL DEFAULT 0,
  `jail` int(11) NOT NULL DEFAULT 0,
  `jail_reason` varchar(255) NOT NULL DEFAULT '',
  `fedjail` int(11) NOT NULL DEFAULT 0,
  `user_level` int(11) NOT NULL DEFAULT 1,
  `gender` enum('Male','Female') NOT NULL DEFAULT 'Male',
  `daysold` int(11) NOT NULL DEFAULT 0,
  `signedup` int(11) NOT NULL DEFAULT 0,
  `gang` int(11) NOT NULL DEFAULT 0,
  `daysingang` int(11) NOT NULL DEFAULT 0,
  `course` int(11) NOT NULL DEFAULT 0,
  `cdays` int(11) NOT NULL DEFAULT 0,
  `jobrank` int(11) NOT NULL DEFAULT 0,
  `donatordays` int(11) NOT NULL DEFAULT 0,
  `email` varchar(255) NOT NULL DEFAULT '',
  `login_name` varchar(255) NOT NULL DEFAULT '',
  `display_pic` text NOT NULL,
  `duties` varchar(255) NOT NULL DEFAULT 'N/A',
  `bankmoney` int(11) NOT NULL DEFAULT 0,
  `cybermoney` int(11) NOT NULL DEFAULT -1,
  `staffnotes` longtext NOT NULL,
  `mailban` int(11) NOT NULL DEFAULT 0,
  `mb_reason` varchar(255) NOT NULL DEFAULT '',
  `hospreason` varchar(255) NOT NULL DEFAULT '',
  `lastip_login` varchar(255) NOT NULL DEFAULT '127.0.0.1',
  `lastip_signup` varchar(255) NOT NULL DEFAULT '127.0.0.1',
  `last_login` int(11) NOT NULL DEFAULT 0,
  `voted` text NOT NULL,
  `crimexp` int(11) NOT NULL DEFAULT 0,
  `attacking` int(11) NOT NULL DEFAULT 0,
  `verified` int(11) NOT NULL DEFAULT 0,
  `forumban` int(11) NOT NULL DEFAULT 0,
  `fb_reason` varchar(255) NOT NULL DEFAULT '',
  `posts` int(11) NOT NULL DEFAULT 0,
  `forums_avatar` varchar(255) NOT NULL DEFAULT '',
  `forums_signature` varchar(250) NOT NULL DEFAULT '',
  `new_events` int(11) NOT NULL DEFAULT 0,
  `new_mail` int(11) NOT NULL DEFAULT 0,
  `friend_count` int(11) NOT NULL DEFAULT 0,
  `enemy_count` int(11) NOT NULL DEFAULT 0,
  `new_announcements` int(11) NOT NULL DEFAULT 0,
  `boxes_opened` int(11) NOT NULL DEFAULT 0,
  `user_notepad` text NOT NULL,
  `equip_primary` int(11) NOT NULL DEFAULT 0,
  `equip_secondary` int(11) NOT NULL DEFAULT 0,
  `equip_armor` int(11) NOT NULL DEFAULT 0,
  `force_logout` tinyint(4) NOT NULL DEFAULT 0,
  `pass_salt` varchar(8) NOT NULL DEFAULT '',
  `account_type` enum('Demo','Active','Staff','NPC') NOT NULL DEFAULT 'Demo',
  `guild` varchar(20) NOT NULL,
  `guild_points` int(20) NOT NULL DEFAULT 0,
  `ThemeName` varchar(50) NOT NULL DEFAULT 'Default',
  `attack_image` varchar(100) NOT NULL,
  `searches` int(11) NOT NULL DEFAULT 25
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `userstats`
--

CREATE TABLE `userstats` (
  `userid` int(11) NOT NULL DEFAULT 0,
  `strength` float NOT NULL DEFAULT 0,
  `agility` float NOT NULL DEFAULT 0,
  `guard` float NOT NULL DEFAULT 0,
  `labour` float NOT NULL DEFAULT 0,
  `IQ` float NOT NULL DEFAULT 0
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users_roles`
--

CREATE TABLE `users_roles` (
  `id` int(11) NOT NULL,
  `userid` int(11) NOT NULL,
  `staff_role` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `userid` int(11) NOT NULL DEFAULT 0,
  `list` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `willps_accepted`
--

CREATE TABLE `willps_accepted` (
  `dpID` int(11) NOT NULL,
  `dpBUYER` int(11) NOT NULL DEFAULT 0,
  `dpFOR` int(11) NOT NULL DEFAULT 0,
  `dpAMNT` varchar(255) NOT NULL DEFAULT '',
  `dpTIME` int(11) NOT NULL DEFAULT 0,
  `dpTXN` varchar(255) NOT NULL DEFAULT ''
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`appID`);

--
-- Indexes for table `attacklogs`
--
ALTER TABLE `attacklogs`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `bankxferlogs`
--
ALTER TABLE `bankxferlogs`
  ADD PRIMARY KEY (`cxID`);

--
-- Indexes for table `blacklist`
--
ALTER TABLE `blacklist`
  ADD PRIMARY KEY (`bl_ID`);

--
-- Indexes for table `cashxferlogs`
--
ALTER TABLE `cashxferlogs`
  ADD PRIMARY KEY (`cxID`);

--
-- Indexes for table `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`cityid`);

--
-- Indexes for table `contactlist`
--
ALTER TABLE `contactlist`
  ADD PRIMARY KEY (`cl_ID`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`crID`);

--
-- Indexes for table `crimegroups`
--
ALTER TABLE `crimegroups`
  ADD PRIMARY KEY (`cgID`);

--
-- Indexes for table `crimes`
--
ALTER TABLE `crimes`
  ADD PRIMARY KEY (`crimeID`);

--
-- Indexes for table `cron_times`
--
ALTER TABLE `cron_times`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `crystalmarket`
--
ALTER TABLE `crystalmarket`
  ADD PRIMARY KEY (`cmID`);

--
-- Indexes for table `crystalxferlogs`
--
ALTER TABLE `crystalxferlogs`
  ADD PRIMARY KEY (`cxID`);

--
-- Indexes for table `dps_accepted`
--
ALTER TABLE `dps_accepted`
  ADD PRIMARY KEY (`dpID`),
  ADD UNIQUE KEY `dpTXN` (`dpTXN`(64));

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`evID`);

--
-- Indexes for table `fedjail`
--
ALTER TABLE `fedjail`
  ADD PRIMARY KEY (`fed_id`),
  ADD UNIQUE KEY `fed_userid` (`fed_userid`);

--
-- Indexes for table `forum_forums`
--
ALTER TABLE `forum_forums`
  ADD PRIMARY KEY (`ff_id`);

--
-- Indexes for table `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD PRIMARY KEY (`fp_id`);

--
-- Indexes for table `forum_topics`
--
ALTER TABLE `forum_topics`
  ADD PRIMARY KEY (`ft_id`);

--
-- Indexes for table `friendslist`
--
ALTER TABLE `friendslist`
  ADD PRIMARY KEY (`fl_ID`);

--
-- Indexes for table `gangevents`
--
ALTER TABLE `gangevents`
  ADD PRIMARY KEY (`gevID`);

--
-- Indexes for table `gangs`
--
ALTER TABLE `gangs`
  ADD PRIMARY KEY (`gangID`);

--
-- Indexes for table `gangwars`
--
ALTER TABLE `gangwars`
  ADD PRIMARY KEY (`warID`);

--
-- Indexes for table `houses`
--
ALTER TABLE `houses`
  ADD PRIMARY KEY (`hID`);

--
-- Indexes for table `imarketaddlogs`
--
ALTER TABLE `imarketaddlogs`
  ADD PRIMARY KEY (`imaID`);

--
-- Indexes for table `imbuylogs`
--
ALTER TABLE `imbuylogs`
  ADD PRIMARY KEY (`imbID`);

--
-- Indexes for table `imremovelogs`
--
ALTER TABLE `imremovelogs`
  ADD PRIMARY KEY (`imrID`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`inv_id`);

--
-- Indexes for table `itembuylogs`
--
ALTER TABLE `itembuylogs`
  ADD PRIMARY KEY (`ibID`);

--
-- Indexes for table `itemmarket`
--
ALTER TABLE `itemmarket`
  ADD PRIMARY KEY (`imID`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`itmid`);

--
-- Indexes for table `itemselllogs`
--
ALTER TABLE `itemselllogs`
  ADD PRIMARY KEY (`isID`);

--
-- Indexes for table `itemtypes`
--
ALTER TABLE `itemtypes`
  ADD PRIMARY KEY (`itmtypeid`);

--
-- Indexes for table `itemxferlogs`
--
ALTER TABLE `itemxferlogs`
  ADD PRIMARY KEY (`ixID`);

--
-- Indexes for table `jaillogs`
--
ALTER TABLE `jaillogs`
  ADD PRIMARY KEY (`jaID`);

--
-- Indexes for table `jobranks`
--
ALTER TABLE `jobranks`
  ADD PRIMARY KEY (`jrID`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`jID`);

--
-- Indexes for table `logs_cron_fails`
--
ALTER TABLE `logs_cron_fails`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cron` (`cron`);

--
-- Indexes for table `logs_cron_runtimes`
--
ALTER TABLE `logs_cron_runtimes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cron` (`cron`);

--
-- Indexes for table `mail`
--
ALTER TABLE `mail`
  ADD PRIMARY KEY (`mail_id`);

--
-- Indexes for table `oclogs`
--
ALTER TABLE `oclogs`
  ADD PRIMARY KEY (`oclID`);

--
-- Indexes for table `orgcrimes`
--
ALTER TABLE `orgcrimes`
  ADD PRIMARY KEY (`ocID`);

--
-- Indexes for table `polls`
--
ALTER TABLE `polls`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `preports`
--
ALTER TABLE `preports`
  ADD PRIMARY KEY (`prID`);

--
-- Indexes for table `referals`
--
ALTER TABLE `referals`
  ADD PRIMARY KEY (`refID`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`conf_id`);

--
-- Indexes for table `shopitems`
--
ALTER TABLE `shopitems`
  ADD PRIMARY KEY (`sitemID`);

--
-- Indexes for table `shops`
--
ALTER TABLE `shops`
  ADD PRIMARY KEY (`shopID`);

--
-- Indexes for table `stafflog`
--
ALTER TABLE `stafflog`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staffnotelogs`
--
ALTER TABLE `staffnotelogs`
  ADD PRIMARY KEY (`snID`);

--
-- Indexes for table `staff_roles`
--
ALTER TABLE `staff_roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `surrenders`
--
ALTER TABLE `surrenders`
  ADD PRIMARY KEY (`surID`);

--
-- Indexes for table `s_areas`
--
ALTER TABLE `s_areas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `url` (`url`);

--
-- Indexes for table `s_outcomes`
--
ALTER TABLE `s_outcomes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `theme`
--
ALTER TABLE `theme`
  ADD PRIMARY KEY (`ThemeID`);

--
-- Indexes for table `unjaillogs`
--
ALTER TABLE `unjaillogs`
  ADD PRIMARY KEY (`ujaID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userid`);

--
-- Indexes for table `userstats`
--
ALTER TABLE `userstats`
  ADD PRIMARY KEY (`userid`);

--
-- Indexes for table `users_roles`
--
ALTER TABLE `users_roles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `willps_accepted`
--
ALTER TABLE `willps_accepted`
  ADD PRIMARY KEY (`dpID`),
  ADD UNIQUE KEY `dpTXN` (`dpTXN`(64));

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `appID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attacklogs`
--
ALTER TABLE `attacklogs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bankxferlogs`
--
ALTER TABLE `bankxferlogs`
  MODIFY `cxID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blacklist`
--
ALTER TABLE `blacklist`
  MODIFY `bl_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cashxferlogs`
--
ALTER TABLE `cashxferlogs`
  MODIFY `cxID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cities`
--
ALTER TABLE `cities`
  MODIFY `cityid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contactlist`
--
ALTER TABLE `contactlist`
  MODIFY `cl_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `crID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crimegroups`
--
ALTER TABLE `crimegroups`
  MODIFY `cgID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crimes`
--
ALTER TABLE `crimes`
  MODIFY `crimeID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cron_times`
--
ALTER TABLE `cron_times`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `crystalmarket`
--
ALTER TABLE `crystalmarket`
  MODIFY `cmID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `crystalxferlogs`
--
ALTER TABLE `crystalxferlogs`
  MODIFY `cxID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dps_accepted`
--
ALTER TABLE `dps_accepted`
  MODIFY `dpID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `evID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fedjail`
--
ALTER TABLE `fedjail`
  MODIFY `fed_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `forum_forums`
--
ALTER TABLE `forum_forums`
  MODIFY `ff_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `forum_posts`
--
ALTER TABLE `forum_posts`
  MODIFY `fp_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `forum_topics`
--
ALTER TABLE `forum_topics`
  MODIFY `ft_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `friendslist`
--
ALTER TABLE `friendslist`
  MODIFY `fl_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gangevents`
--
ALTER TABLE `gangevents`
  MODIFY `gevID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gangs`
--
ALTER TABLE `gangs`
  MODIFY `gangID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gangwars`
--
ALTER TABLE `gangwars`
  MODIFY `warID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `houses`
--
ALTER TABLE `houses`
  MODIFY `hID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `imarketaddlogs`
--
ALTER TABLE `imarketaddlogs`
  MODIFY `imaID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imbuylogs`
--
ALTER TABLE `imbuylogs`
  MODIFY `imbID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imremovelogs`
--
ALTER TABLE `imremovelogs`
  MODIFY `imrID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `inv_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `itembuylogs`
--
ALTER TABLE `itembuylogs`
  MODIFY `ibID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `itemmarket`
--
ALTER TABLE `itemmarket`
  MODIFY `imID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `itmid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `itemselllogs`
--
ALTER TABLE `itemselllogs`
  MODIFY `isID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `itemtypes`
--
ALTER TABLE `itemtypes`
  MODIFY `itmtypeid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `itemxferlogs`
--
ALTER TABLE `itemxferlogs`
  MODIFY `ixID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jaillogs`
--
ALTER TABLE `jaillogs`
  MODIFY `jaID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobranks`
--
ALTER TABLE `jobranks`
  MODIFY `jrID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `jID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs_cron_fails`
--
ALTER TABLE `logs_cron_fails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs_cron_runtimes`
--
ALTER TABLE `logs_cron_runtimes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mail`
--
ALTER TABLE `mail`
  MODIFY `mail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `oclogs`
--
ALTER TABLE `oclogs`
  MODIFY `oclID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orgcrimes`
--
ALTER TABLE `orgcrimes`
  MODIFY `ocID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `polls`
--
ALTER TABLE `polls`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `preports`
--
ALTER TABLE `preports`
  MODIFY `prID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `referals`
--
ALTER TABLE `referals`
  MODIFY `refID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `conf_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `shopitems`
--
ALTER TABLE `shopitems`
  MODIFY `sitemID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shops`
--
ALTER TABLE `shops`
  MODIFY `shopID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stafflog`
--
ALTER TABLE `stafflog`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staffnotelogs`
--
ALTER TABLE `staffnotelogs`
  MODIFY `snID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff_roles`
--
ALTER TABLE `staff_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `surrenders`
--
ALTER TABLE `surrenders`
  MODIFY `surID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `s_areas`
--
ALTER TABLE `s_areas`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `s_outcomes`
--
ALTER TABLE `s_outcomes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `theme`
--
ALTER TABLE `theme`
  MODIFY `ThemeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `unjaillogs`
--
ALTER TABLE `unjaillogs`
  MODIFY `ujaID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userid` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users_roles`
--
ALTER TABLE `users_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `willps_accepted`
--
ALTER TABLE `willps_accepted`
  MODIFY `dpID` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
