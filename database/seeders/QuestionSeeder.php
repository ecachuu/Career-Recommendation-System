<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        // Part 1: 10 Career Interest Questions (Order 1 - 10)
        $interestQuestions = [
            ['order' => 1,  'role_name' => 'Software Developer',       'text' => 'Building websites, apps, or software features from scratch.'],
            ['order' => 2,  'role_name' => 'Software QA Engineer',     'text' => 'Testing apps, hunting down bugs, and making sure software works reliably before release.'],
            ['order' => 3,  'role_name' => 'Data Analyst',             'text' => 'Digging into data, spotting trends, and presenting findings through charts or dashboards.'],
            ['order' => 4,  'role_name' => 'Machine Learning Engineer','text' => 'Training AI models that recognise patterns and make predictions from data.'],
            ['order' => 5,  'role_name' => 'Cybersecurity Analyst',    'text' => 'Monitoring systems for threats, investigating alerts, and defending against cyberattacks.'],
            ['order' => 6,  'role_name' => 'Penetration Tester',       'text' => 'Ethically probing websites and networks to uncover security flaws before attackers do.'],
            ['order' => 7,  'role_name' => 'Network Administrator',    'text' => 'Setting up, maintaining, and troubleshooting networks and servers.'],
            ['order' => 8,  'role_name' => 'Cloud Engineer',           'text' => 'Deploying and managing scalable apps and infrastructure on cloud platforms.'],
            ['order' => 9,  'role_name' => 'IT Business Analyst',      'text' => 'Turning business user needs into clear system requirements and workflows.'],
            ['order' => 10, 'role_name' => 'ERP Consultant',           'text' => 'Configuring enterprise software like SAP or ERP systems for daily business operations.'],
        ];

        foreach ($interestQuestions as $q) {
            $roleId = DB::table('career_roles')->where('role_name', $q['role_name'])->value('role_id');

            DB::table('questions')->updateOrInsert(
                ['question_order' => $q['order']],
                [
                    'question_text' => $q['text'],
                    'question_type' => 'interest',
                    'skill_id'      => null,
                    'role_id'       => $roleId,
                ]
            );
        }

        // Part 2: 18 Skill Proficiency Questions (Order 11 - 28)
        $skillQuestions = [
            ['order' => 11, 'skill_name' => 'Python',                      'text' => 'Have you written or edited a Python script or program? (For example: variables, loops, functions, or a small class assignment)'],
            ['order' => 12, 'skill_name' => 'Java',                        'text' => 'Have you built or worked on a program using Java? (For example: classes, methods, OOP coursework, or a backend/desktop app)'],
            ['order' => 13, 'skill_name' => 'JavaScript',                  'text' => 'Have you used JavaScript to make a webpage or app interactive? (For example: handling button clicks, forms, or dynamic page behaviour)'],
            ['order' => 14, 'skill_name' => 'HTML/CSS',                    'text' => 'Have you structured and styled a webpage using HTML and CSS? (For example: page layouts, responsive styling, Bootstrap, or Tailwind)'],
            ['order' => 15, 'skill_name' => 'Git',                         'text' => 'Have you used Git or GitHub to track changes in a coding project? (For example: making commits, pushing code, or working with branches)'],
            ['order' => 16, 'skill_name' => 'Manual Testing / SIT / UAT',  'text' => 'Have you tested an app or website to catch bugs and check if features work properly? (For example: following test cases, reporting bugs, or doing UAT)'],
            ['order' => 17, 'skill_name' => 'SQL',                         'text' => 'Have you written SQL queries to pull, filter, or update data in a database? (For example: SELECT, JOIN, WHERE, or database lab exercises)'],
            ['order' => 18, 'skill_name' => 'Power BI',                    'text' => 'Have you turned raw data into charts or dashboards using Power BI or spreadsheets? (For example: visual reports, charts, pivot tables, or formulas)'],
            ['order' => 19, 'skill_name' => 'Pandas / NumPy',              'text' => 'Have you cleaned, filtered, or analysed a dataset using Python libraries like Pandas or NumPy? (For example: handling missing values or exploring CSV data)'],
            ['order' => 20, 'skill_name' => 'Machine Learning',            'text' => 'Have you trained or tested a machine learning model on a dataset? (For example: classification, regression, scikit-learn, or a predictive mini-project)'],
            ['order' => 21, 'skill_name' => 'TCP/IP & Routing',            'text' => 'Have you configured or troubleshot a computer network? (For example: IP addressing, routers/switches, VLANs, or Packet Tracer labs)'],
            ['order' => 22, 'skill_name' => 'Linux',                       'text' => 'Have you used Linux terminal commands to manage files, permissions, or system processes? (For example: Ubuntu, Bash navigation, or server labs)'],
            ['order' => 23, 'skill_name' => 'SOC Operations',              'text' => 'Have you monitored system logs, security alerts, or investigated suspicious activity? (For example: reviewing event logs, SIEM tools, or incident triage)'],
            ['order' => 24, 'skill_name' => 'Penetration Testing',         'text' => 'Have you practised finding security weaknesses in a lab website or system? (For example: authorised CTF exercises, OWASP labs, or vulnerability scans)'],
            ['order' => 25, 'skill_name' => 'AWS',                         'text' => 'Have you deployed an app or set up servers or storage on a cloud platform like AWS? (For example: launching a virtual machine, cloud storage, or hosted app)'],
            ['order' => 26, 'skill_name' => 'Docker',                      'text' => 'Have you packaged or run an application inside a Docker container? (For example: using a container image, writing a Dockerfile, or running containers locally)'],
            ['order' => 27, 'skill_name' => 'Requirements Gathering / BRD','text' => 'Have you gathered user requirements, written user stories, or mapped system workflows? (For example: preparing an SRS/BRD document, use-case diagrams, or process flowcharts)'],
            ['order' => 28, 'skill_name' => 'ERP Systems',                 'text' => 'Have you worked with enterprise business software like SAP, ERP, or CRM systems? (For example: SAP modules, inventory/finance workflows, or Salesforce/Dynamics labs)'],
        ];

        foreach ($skillQuestions as $q) {
            $skillId = DB::table('skills')->where('skill_name', $q['skill_name'])->value('skill_id');

            DB::table('questions')->updateOrInsert(
                ['question_order' => $q['order']],
                [
                    'question_text' => $q['text'],
                    'question_type' => 'skill',
                    'skill_id'      => $skillId,
                    'role_id'       => null,
                ]
            );
        }
    }
}