<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        // Part 1: 18 Skill Proficiency Questions (mapped to canonical skill_name in SkillSeeder)
        $skillQuestions = [
            // Group 1: Programming & Software Building
            [
                'order' => 1,
                'skill_name' => 'Python',
                'text' => 'Have you written or edited a Python script or program? (For example: variables, loops, functions, or a small class assignment)',
            ],
            [
                'order' => 2,
                'skill_name' => 'Java',
                'text' => 'Have you built or worked on a program using Java? (For example: classes, methods, OOP coursework, or a backend/desktop app)',
            ],
            [
                'order' => 3,
                'skill_name' => 'JavaScript',
                'text' => 'Have you used JavaScript to make a webpage or app interactive? (For example: handling button clicks, forms, or dynamic page behaviour)',
            ],
            [
                'order' => 4,
                'skill_name' => 'HTML/CSS',
                'text' => 'Have you structured and styled a webpage using HTML and CSS? (For example: page layouts, responsive styling, Bootstrap, or Tailwind)',
            ],
            [
                'order' => 5,
                'skill_name' => 'Git',
                'text' => 'Have you used Git or GitHub to track changes in a coding project? (For example: making commits, pushing code, or working with branches)',
            ],
            [
                'order' => 6,
                'skill_name' => 'Manual Testing / SIT / UAT',
                'text' => 'Have you tested an app or website to catch bugs and check if features work properly? (For example: following test cases, reporting bugs, or doing UAT)',
            ],

            // Group 2: Data & Intelligent Systems
            [
                'order' => 7,
                'skill_name' => 'SQL',
                'text' => 'Have you written SQL queries to pull, filter, or update data in a database? (For example: SELECT, JOIN, WHERE, or database lab exercises)',
            ],
            [
                'order' => 8,
                'skill_name' => 'Power BI',
                'text' => 'Have you turned raw data into charts or dashboards using Power BI or spreadsheets? (For example: visual reports, charts, pivot tables, or formulas)',
            ],
            [
                'order' => 9,
                'skill_name' => 'Pandas / NumPy',
                'text' => 'Have you cleaned, filtered, or analysed a dataset using Python libraries like Pandas or NumPy? (For example: handling missing values or exploring CSV data)',
            ],
            [
                'order' => 10,
                'skill_name' => 'Machine Learning',
                'text' => 'Have you trained or tested a machine learning model on a dataset? (For example: classification, regression, scikit-learn, or a predictive mini-project)',
            ],

            // Group 3: Networks, Security & Cloud Infrastructure
            [
                'order' => 11,
                'skill_name' => 'TCP/IP & Routing',
                'text' => 'Have you configured or troubleshot a computer network? (For example: IP addressing, routers/switches, VLANs, or Packet Tracer labs)',
            ],
            [
                'order' => 12,
                'skill_name' => 'Linux',
                'text' => 'Have you used Linux terminal commands to manage files, permissions, or system processes? (For example: Ubuntu, Bash navigation, or server labs)',
            ],
            [
                'order' => 13,
                'skill_name' => 'SOC Operations',
                'text' => 'Have you monitored system logs, security alerts, or investigated suspicious activity? (For example: reviewing event logs, SIEM tools, or incident triage)',
            ],
            [
                'order' => 14,
                'skill_name' => 'Penetration Testing',
                'text' => 'Have you practised finding security weaknesses in a lab website or system? (For example: authorised CTF exercises, OWASP labs, or vulnerability scans)',
            ],
            [
                'order' => 15,
                'skill_name' => 'AWS',
                'text' => 'Have you deployed an app or set up servers or storage on a cloud platform like AWS? (For example: launching a virtual machine, cloud storage, or hosted app)',
            ],
            [
                'order' => 16,
                'skill_name' => 'Docker',
                'text' => 'Have you packaged or run an application inside a Docker container? (For example: using a container image, writing a Dockerfile, or running containers locally)',
            ],

            // Group 4: Enterprise Systems & Business Analysis
            [
                'order' => 17,
                'skill_name' => 'Requirements Gathering / BRD',
                'text' => 'Have you gathered user requirements, written user stories, or mapped system workflows? (For example: preparing an SRS/BRD document, use-case diagrams, or process flowcharts)',
            ],
            [
                'order' => 18,
                'skill_name' => 'ERP Systems',
                'text' => 'Have you worked with enterprise business software like SAP, ERP, or CRM systems? (For example: SAP modules, inventory/finance workflows, or Salesforce/Dynamics labs)',
            ],
        ];

        foreach ($skillQuestions as $q) { //q represent a single item in skillsQuestions, eg. skill name erp systems
            $skillId = DB::table('skills')
                ->where('skill_name', $q['skill_name']) //matchkan skill_name in skills table with skill_name in skillQuestions array
                ->value('skill_id');

            DB::table('questions')->updateOrInsert(
                ['question_order' => $q['order']],
                [
                    'question_text' => $q['text'],
                    'question_type' => 'skill',
                    'skill_id' => $skillId,
                    'role_id' => null,
                ]
            );
        }

        // Part 2: 10 Career Interest Questions (1-to-1 mapped to role_name in career_roles)
        $interestQuestions = [
            [
                'order' => 19,
                'role_name' => 'Software Developer',
                'text' => 'How much would you enjoy building websites, apps, or software features from scratch?',
            ],
            [
                'order' => 20,
                'role_name' => 'Software QA Engineer',
                'text' => 'How much would you enjoy testing apps, hunting down hidden bugs, and making sure products work smoothly before release?',
            ],
            [
                'order' => 21,
                'role_name' => 'Data Analyst',
                'text' => 'How much would you enjoy digging into data, spotting trends, and explaining findings through charts or dashboards?',
            ],
            [
                'order' => 22,
                'role_name' => 'Machine Learning Engineer',
                'text' => 'How much would you enjoy teaching computers to recognise patterns and make predictions using data and AI models?',
            ],
            [
                'order' => 23,
                'role_name' => 'Cybersecurity Analyst',
                'text' => 'How much would you enjoy monitoring systems for threats, investigating alerts, and defending an organisation from cyberattacks?',
            ],
            [
                'order' => 24,
                'role_name' => 'Penetration Tester',
                'text' => 'How much would you enjoy thinking like an ethical hacker to uncover security flaws before attackers do?',
            ],
            [
                'order' => 25,
                'role_name' => 'Network Administrator',
                'text' => 'How much would you enjoy setting up, maintaining, and troubleshooting the networks and servers that keep everything connected?',
            ],
            [
                'order' => 26,
                'role_name' => 'Cloud Engineer',
                'text' => 'How much would you enjoy deploying and managing scalable apps and infrastructure on cloud platforms?',
            ],
            [
                'order' => 27,
                'role_name' => 'IT Business Analyst',
                'text' => 'How much would you enjoy bridging the gap between business users and tech teams—turning real-world needs into clear system requirements?',
            ],
            [
                'order' => 28,
                'role_name' => 'ERP Consultant',
                'text' => 'How much would you enjoy configuring and tailoring large enterprise software (like SAP or ERP systems) to help companies run their daily operations smoothly?',
            ],
        ];

        foreach ($interestQuestions as $q) {
            $roleId = DB::table('career_roles')
                ->where('role_name', $q['role_name']) //matchkan role_name in career_roles table with role_name in interestQuestions array
                ->value('role_id'); //grabs the role_id from career_roles table where role_name matches the role_name in interestQuestions array

            DB::table('questions')->updateOrInsert(
                ['question_order' => $q['order']],
                [
                    'question_text' => $q['text'],
                    'question_type' => 'interest',
                    'skill_id' => null,
                    'role_id' => $roleId,
                ]
            );
        }
    }
}