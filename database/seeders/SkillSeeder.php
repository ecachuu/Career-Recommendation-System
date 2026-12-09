<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        // Canonical skill_name => array of lowercase synonym_text variations
        // Including the canonical name itself in lowercase ensures one-table lookup during extraction
        $skillsMap = [
            // 1. Programming Languages
            'Python' => ['python', 'python3'],
            'SQL' => ['sql', 't-sql', 'pl/sql'],
            'Bash / Shell Scripting' => ['bash', 'shell scripting', 'shell script', 'powershell'],
            'Java' => ['java', 'java ee', 'j2ee'],
            'JavaScript' => ['javascript', 'js', 'es6', 'ecmascript'],
            'C#' => ['c#', 'csharp', '.net', 'asp.net', '.net core'],
            'TypeScript' => ['typescript', 'ts'],
            'C++' => ['c++', 'cpp'],
            'Go' => ['golang', 'go programming', 'go language'],
            'PHP' => ['php', 'php8'],
            'Kotlin' => ['kotlin'],
            'Swift' => ['swift'],

            // 2. Web & Mobile Frameworks
            'REST API' => ['rest api', 'rest apis', 'restful', 'restful api', 'graphql'],
            'Microservices' => ['microservices', 'microservice', 'microservice architecture'],
            'React' => ['react', 'reactjs', 'react.js'],
            'Node.js' => ['node.js', 'nodejs', 'node js'],
            'Playwright / Cypress' => ['playwright', 'cypress'],
            'Angular' => ['angular', 'angularjs'],
            'Spring Boot' => ['spring boot', 'spring framework'],
            'HTML/CSS' => ['html', 'html5', 'css', 'css3', 'bootstrap', 'tailwind'],
            'React Native' => ['react native'],
            'Vue.js' => ['vue', 'vuejs', 'vue.js'],
            'Django' => ['django'],
            'Laravel' => ['laravel'],

            // 3. Databases
            'MySQL' => ['mysql'],
            'PostgreSQL' => ['postgresql', 'postgres'],
            'Microsoft SQL Server' => ['ms sql', 'mssql', 'sql server'],
            'NoSQL' => ['nosql'],
            'MongoDB' => ['mongodb', 'mongo'],
            'Redis' => ['redis'],
            'Oracle Database' => ['oracle db', 'oracle database'],

            // 4. Cloud & DevOps
            'Microsoft Azure' => ['azure', 'microsoft azure', 'azure devops'],
            'AWS' => ['aws', 'amazon web services', 'ec2', 'aws lambda'],
            'CI/CD' => ['ci/cd', 'cicd', 'jenkins', 'github actions', 'gitlab ci'],
            'Linux' => ['linux', 'ubuntu', 'red hat', 'rhel', 'centos'],
            'Terraform' => ['terraform', 'infrastructure as code', 'iac'],
            'Google Cloud Platform (GCP)' => ['gcp', 'google cloud', 'google cloud platform'],
            'VMware' => ['vmware', 'virtualization', 'hyper-v', 'esxi'],
            'Kubernetes' => ['kubernetes', 'k8s', 'eks', 'aks'],
            'Git' => ['git', 'github', 'gitlab', 'bitbucket'],
            'Docker' => ['docker', 'containerization'],

            // 5. Data & AI
            'Machine Learning' => ['machine learning', 'scikit-learn', 'mlops'],
            'Generative AI / LLM' => ['generative ai', 'genai', 'llm', 'llms', 'rag', 'langchain', 'agentic ai'],
            'Microsoft Excel' => ['excel', 'microsoft excel', 'pivot table', 'pivot tables', 'vlookup'],
            'Power BI' => ['power bi', 'powerbi', 'dax'],
            'ETL / Data Pipelines' => ['etl', 'data pipeline', 'data pipelines', 'airflow', 'spark', 'databricks'],
            'PyTorch' => ['pytorch'],
            'Tableau' => ['tableau'],
            'Deep Learning' => ['deep learning', 'neural network', 'neural networks'],
            'TensorFlow' => ['tensorflow'],
            'NLP' => ['nlp', 'natural language processing'],
            'Pandas / NumPy' => ['pandas', 'numpy'],
            'Data Warehousing' => ['data warehouse', 'data warehousing', 'snowflake', 'bigquery', 'redshift'],

            // 6. QA & Testing
            'Manual Testing / SIT / UAT' => ['manual testing', 'sit', 'uat', 'regression testing', 'test cases', 'functional testing'],
            'Test Automation' => ['test automation', 'automated testing', 'qa automation'],
            'Performance Testing' => ['jmeter', 'performance testing', 'load testing'],
            'Selenium' => ['selenium', 'selenium webdriver'],
            'API Testing' => ['postman', 'api testing', 'soapui'],

            // 7. Cybersecurity
            'ISO 27001 / NIST / GRC' => ['iso 27001', 'iso27001', 'nist', 'grc', 'compliance', 'pdpa'],
            'SOC Operations' => ['soc', 'security operations', 'secops'],
            'Incident Response' => ['incident response', 'threat hunting', 'triage', 'edr'],
            'SIEM' => ['siem', 'splunk', 'qradar', 'microsoft sentinel'],
            'Vulnerability Assessment' => ['vulnerability assessment', 'vulnerability management', 'nessus', 'qualys'],
            'IAM / PAM' => ['iam', 'privileged access', 'active directory', 'cyberark'],
            'Penetration Testing' => ['penetration testing', 'pentesting', 'ethical hacking', 'red team'],

            // 8. Networking
            'TCP/IP & Routing' => ['tcp/ip', 'routing', 'switching', 'bgp', 'ospf', 'vlan', 'lan/wan'],
            'Firewall & Network Security' => ['firewall', 'firewalls', 'fortinet', 'fortigate', 'palo alto', 'vpn'],
            'Cisco Networking' => ['cisco', 'ccna', 'ccnp'],

            // 9. Enterprise Systems & Business Analysis
            'Agile / Scrum' => ['agile', 'scrum', 'kanban'],
            'ERP Systems' => ['erp', 'netsuite', 'dynamics 365', 'business central', 'kingdee'],
            'Requirements Gathering / BRD' => ['requirements gathering', 'requirement gathering', 'brd', 'user stories', 'functional specification'],
            'SAP' => ['sap', 'sap s/4hana', 'sap b1', 'sap sd', 'sap fico'],
            'Jira / Confluence' => ['jira', 'confluence'],
            'Business Process Modeling' => ['bpm', 'bpmn', 'process mapping', 'process improvement'],
            'Salesforce' => ['salesforce', 'crm'],
        ];

        foreach ($skillsMap as $canonicalName => $synonyms) {
            // Upsert canonical skill into `skills`
            DB::table('skills')->updateOrInsert( //updateOrInsert is used to avoid duplicates and ensure that the canonical skill is present in the `skills` table, if doesnt exist, laravel will insert it, if already exists, laravel leaves in alone
                ['skill_name' => $canonicalName],
                ['skill_name' => $canonicalName]
            );

            $skillId = DB::table('skills')
                ->where('skill_name', $canonicalName)
                ->value('skill_id'); // Retrieve the skill_id of the canonical skill

            foreach ($synonyms as $synonym) {
                $cleanSynonym = strtolower(trim($synonym)); // Ensure the synonym is in lowercase and trimmed of whitespace

                DB::table('skills_synonyms')->updateOrInsert( //saves each synonym into skills_synonyms table and points its foreign key to the canonical skill id in skills table
                    ['synonym_text' => $cleanSynonym],
                    ['skill_id' => $skillId]
                );
            }
        }
    }
}