<?php

namespace Database\Seeders;

use App\Models\CareerRole;
use Illuminate\Database\Seeder;

class CareerRoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            // Branch 1: Software Development & Testing
            [
                'role_name'   => 'Software Developer',
                'it_branch'   => 'Software Development & Testing',
                'description' => 'Software Developers turn ideas and user needs into working digital products. They plan how an application should behave, write and maintain the code behind it, fix problems, and improve features as requirements change. Depending on the team, they may focus on websites, mobile apps, business systems or backend services.',
            ],
            [
                'role_name'   => 'Software QA Engineer',
                'it_branch'   => 'Software Development & Testing',
                'description' => 'Software QA Engineers help ensure that applications behave as expected before and after release. They examine how a product works from a user’s perspective, identify unexpected behaviour and communicate clear evidence of defects. The role can include manual testing as well as writing automated tests.',
            ],

            // Branch 2: Data & Artificial Intelligence
            [
                'role_name'   => 'Data Analyst',
                'it_branch'   => 'Data & Artificial Intelligence',
                'description' => 'Data Analysts help organisations make better-informed decisions by turning raw data into understandable findings. They gather information from different sources, check its quality, look for patterns and explain what the results may mean. The role combines technical analysis with clear communication.',
            ],
            [
                'role_name'   => 'Machine Learning Engineer',
                'it_branch'   => 'Data & Artificial Intelligence',
                'description' => 'Machine Learning Engineers develop and maintain software systems that use data to identify patterns or make predictions. They work between software engineering and applied machine learning, turning experimental models into systems that can be tested, deployed and monitored. The work often involves substantial programming and data preparation.',
            ],

            // Branch 3: Cybersecurity
            [
                'role_name'   => 'Cybersecurity Analyst',
                'it_branch'   => 'Cybersecurity',
                'description' => 'Cybersecurity Analysts help protect an organisation’s systems, networks and information. They monitor security events, investigate suspicious activity and support the response to potential incidents. The role is often focused on detection, analysis, risk reduction and following established security procedures.',
            ],
            [
                'role_name'   => 'Penetration Tester',
                'it_branch'   => 'Cybersecurity',
                'description' => 'Penetration Testers assess the security of systems by testing them in an authorised and controlled way. They use attacker-style techniques to discover weaknesses before malicious actors can exploit them. The work requires curiosity, methodical problem-solving and strict respect for the agreed scope and permission.',
            ],

            // Branch 4: IT Infrastructure & Cloud
            [
                'role_name'   => 'Network Administrator',
                'it_branch'   => 'IT Infrastructure & Cloud',
                'description' => 'Network Administrators help keep an organisation’s wired and wireless networks available, reliable and secure. They configure and maintain network equipment, monitor performance and investigate connectivity problems so that staff and services can communicate. The role requires steady troubleshooting and attention to system uptime.',
            ],
            [
                'role_name'   => 'Cloud Engineer',
                'it_branch'   => 'IT Infrastructure & Cloud',
                'description' => 'Cloud Engineers build, configure and maintain technology infrastructure hosted on cloud platforms. They help teams deploy applications and services in environments that can scale, remain available and meet security requirements. The role often combines networking, operating systems, automation and cloud-provider tools.',
            ],

            // Branch 5: Enterprise Systems & IT Consulting
            [
                'role_name'   => 'ERP Consultant',
                'it_branch'   => 'Enterprise Systems & IT Consulting',
                'description' => 'ERP Consultants help organisations streamline their core business operations—such as finance, supply chain, and human resources—using integrated enterprise software like SAP or Oracle. They analyse company workflows, configure system modules to fit business rules, and guide staff through smooth system rollouts. The role blends business process understanding with technical system configuration.',
            ],
            [
                'role_name'   => 'IT Business Analyst',
                'it_branch'   => 'Enterprise Systems & IT Consulting',
                'description' => 'IT Business Analysts bridge the gap between non-technical business stakeholders and software development teams. They gather user requirements, map out existing processes, and translate business needs into clear system specifications that developers can build. The role relies heavily on structured problem-solving, communication, and documentation.',
            ],
        ];

        foreach ($roles as $role) {
            CareerRole::updateOrCreate(
                ['role_name' => $role['role_name']],
                [
                    'it_branch'   => $role['it_branch'],
                    'description' => $role['description'],
                ]
            );
        }
    }
}