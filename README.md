# TopoMojo Plugin for Moodle

## Table of Contents

1. [Description](#description)
2. [Features](#features)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Configuration](#configuration)
6. [Usage](#usage)
7. [License](#license)

## Description

The **TopoMojo Plugin for Moodle** is an activity plugin that integrates TopoMojo labs and exercises into the Moodle Learning Management System (LMS). It enables users to access virtual labs, view Markdown content, and complete challenge questions directly from within Moodle.

>This documentation is meant for Moodle system administrators.

## Features

- Embed and/or link TopoMojo labs into Moodle activities.
- Import challenge questions from TopoMojo and manage in Moodle's quiz and grading systems.
- Automatic question import on activity save - questions sync when you create or update activities.
- Support for lab variants - use specific variants or random mode to import all variants.
- Manual question preservation - add Moodle questions (True/False, Multiple Choice, etc.) alongside TopoMojo questions, preserved across variant switches.
- Configure lab access, grading methods, attempts, and durations.
- Import and map TopoMojo workspace tags for better organization within Moodle.
- Pre-deploy and schedule student labs to reduce infrastructure load during peak times.

## Requirements

1. Moodle 5.0 or above.
2. TopoMojo deployed and operational. Version 2.13.0 or later is recommended: console tickets use its gamespace ticket route, which signs the student in as their own player. On older TopoMojo, turn on **Use legacy console tickets** (see below).
3. On TopoMojo 2.13.0 or later, Moodle's TopoMojo account must have the TopoMojo **Administrator** role. That account is the user that owns the API key or, without an API key, Moodle's connected OAuth2 system account. TopoMojo 2.13.0 only lets an administrator register gamespaces for other players and issue console tickets for them. Set the role in TopoMojo's user administration, or through the identity provider's role mapping if TopoMojo takes roles from it. Older TopoMojo doesn't need the Administrator role to register gamespaces. With legacy console tickets, students sign in as this account, so use the least-privileged account that works.
4. [TopoMojo Question Type plugin](https://github.com/cmu-sei/moodle-qtype_mojomatch) installed.
5. [TopoMojo Question Behavior plugin](https://github.com/cmu-sei/moodle-qbehaviour_mojomatch) installed.

## Installation

System admin-type users or users who have the appropriate permissions should follow the procedures below to download and install the TopoMojo for Moodle plugin.

1. Download the plugin from this repo.
2. Extract the plugin into the `mod/topomojo` directory of your Moodle instance.
3. Log into your Moodle as a site administrator or with the appropriate permissions.
4. Navigate to **Site administration**, **Plugins**, **Install plugins**.
5. Upload the plugin zip file (for example, **Admin Moodle TopoMojo Plugin.zip**) and click **Upload this file**.
6. Click **Install plugin from the ZIP file**.
7. Follow the prompts to complete the installation process.

### Verifying your installation

1. Navigate to **Site administration**, **Plugins**, **Manage Activities**.
2. Confirm that the TopoMojo plugin appears in the list of installed activities.
3. Verify that the required *mojomatch* plugins (Question Type and Question Behavior) are also installed.

![moodle plugin list](img/plugin-list.png)

## Configuration

Access configurable global settings in Moodle by navigating to **Site Administration**, **Plugins**,  **TopoMojo**. Following is an explanation of the settings.

#### General Settings

**Enable Oauth2 System Account:** Enables the use of the Oauth2 system account for integration with Topomojo. This will remove the requirement of apikeys.

**Issuer Id:** Oauth2 Issuer ID for Applications. Select the desired issuer to be used from the dropdown.

**Display Mode:** Determines how labs will be displayed in Moodle.

- *Embed Lab inside Moodle:* The lab will appear embedded within a Moodle activity page. This is the default.
- *Display Link to TopoMojo:* A link to open the lab in a new tab or window i provided.

**Workspace Selection Method:** Configures how administrators or teachers select workspaces when setting up a TopoMojo activity.

- *Dropdown:* Displays a simple dropdown menu of workspaces.
- *Searchable:* Enables a search box for quickly finding workspaces. This is the default.
- *Manual:* Requires manual entry of a workspace ID.

**Filter Workspaces:** Enables filtering of available workspaces based on audience tags. The default is **No**. When enabled, an additional option, the  **Audience Filter** becomes available.

**Audience Filter:** Enter the tag or audience criteria for filtering workspaces.

#### API Integration

By default, all of these fields are empty and should be completed during the setup process.

**TopoMojo API Base URL:** The API endpoint URL for the TopoMojo server (e.g., `https://topomojo.example.com/api`).

**TopoMojo Base URL:** The base URL of the TopoMojo server used for linking and embedding (e.g., `https://topomojo.example.com`).

**Use legacy console tickets:** Only for TopoMojo older than 2.13.0, which has no gamespace ticket route. VM console tickets then sign in to TopoMojo as Moodle's own TopoMojo account, instead of as the student, so a student holding one can reach other labs. If that account is a TopoMojo administrator, the student gets an administrator session. Leave it off on TopoMojo 2.13.0 or later.

**Enable External API Key:** If the use of the Oauth2 system account is not desired, check this option to enable the use of an API key. **Enable External Manager User must also be enabled, and the associated Manager Name must be entered.**

**API Key:** The authentication key required for secure communication between Moodle and TopoMojo. This key is issued by the TopoMojo administrator.

**Enable External Manager User:** If the use of the Oauth2 system account is not desired, check this option to set the manager name that holds the API key set. This setting is required when **Enable External API Key** is enabled.

**Manager Name:** Specifies the manager name used for identifying the TopoMojo API integration instance.

![general settings](img/general-settings-v2.png)

#### Limits and Constraints

**Maximum Tries Per Question:** The highest value instructors can choose for **Tries per question** on an activity. Unlimited is always available. The default is `10`.

**Default Lab Attempts Allowed:** The starting value of **Lab attempts allowed** on a new activity, which is how many times a student can launch the lab. Set `0` for unlimited. The default is `0`.

**Maximum Active Labs:** Limits the number of active labs a student can have at one time. Set `0` for unlimited active labs. The default is `2`.

![limits and constraints](img/limits-constraints.png)

#### Tag Management

**Import Tags:** Enables the import of tags from TopoMojo workspaces. The default is **No**.

**Create Tags:** Automatically creates Moodle tags from imported TopoMojo workspace tags. The default is **No**.

**Tag Collection:** Allows administrators to assign imported tags to a specific Moodle tag collection for organization. The default is **Default Moodle tag collection**.

**Map Tags:** Enables mapping of imported tags for better alignment with Moodle's tagging systems. The default is **No**.

![tag management](img/tags.png)

## Usage

### Adding a TopoMojo Activity

Follow the procedures below to add a TopoMojo activity to a course in Moodle.

1. Navigate to your desired course and click **Add an activity or resource**.
2. Select TopoMojo from the activity/resource list.
3. Under **General**, complete the following.
   - **Description:** Provide a description of the activity, visible to students if enabled. 
   - **TopoMojo Workspace:** Use the dropdown or search field to select a TopoMojo workspace. Workspaces can be filtered by audience or tags depending on the plugin configuration.
   - **Variant:** Specify a variant of the lab. Options:
     - **Specific variant (1, 2, 3...):** All students use the same variant
     - **Random variant (0):** Questions from all variants are imported; each student would be randomly assigned a variant upon deployment (Note: per-student assignment not yet implemented - random mode currently imports all variants to question bank only)

![activity general settings](img/activity-general-settings.png)

4. Under **Appearance**, complete the following:
   - **Display Mode:** Either embed labs within Moodle or link externally to the TopoMojo application. 
   - **Clock:** Set how the timing information is displayed.
     - **Hidden:** No timing information is displayed.
     - **Countdown:** Displays a countdown timer.
     - **Timer:** Displays elapsed time.

![appearance settings](img/appearance-settings.png)

5. Under **Grade**, complete the following:
   - **Grade:** Set the maximum grade for the activity.
   - **Grading method:** First attempt, Last completed attempt, Average of all attempts, Highest attempt.

![grade settings](img/grade-settings.png)

6. Finally, under **Timing**, specify the following:
   - **Open the activity**/**Close the activity:** These are your start/end dates.
   - **Duration:** The total time permitted to complete the lab in minutes.
   - **Extend Lab:** Check to allow the lab time to extend if needed (requires **Countdown** as the Clock value).

![timing settings](img/timing-settings.png)

### Launching a TopoMojo Activity

Follow the procedures below to launch and complete a lab using the TopoMojo for Moodle plugin.

1. In Moodle, locate the course that contains the TopoMojo activity.
2. In the course, select a TopoMojo activity (denoted by the TopoMojo icon). See the screen print below.
3. Read the preview of the lab instructions and click **Launch Lab**. This deploys the lab on TopoMojo.
4. Read the full lab instructions and attempt to complete the lab. Most likely, after reading the instructions, your first step will be to launch one of the provided virtual machines (e.g., kali) and start your work.

![topomojo activity icon](img/topo-icon.png)

**Timer:** Displays a countdown until the lab expires.

**Extend Lab:** If enabled by a Moodle admin, permits the user to extend the time to complete the lab.

**End Lab:** Destroys the lab in TopoMojo.

**Generate Invite:** Creates an invitation link for others to join the deployed lab. Give the link to a colleague or friend who can join and help.

**Challenge tab:** Contains the questions that must be answered to complete the activity.

**Review Activity Attempts:** Tracks the user's performance history.

### Managing Lab Deployments

The **Manage Deployments** feature lets course teachers pre-deploy student labs or schedule deployments before students need them. Rather than deploying all labs at the same time when students begin an activity, teachers can spread deployments over time to reduce infrastructure load.

Students can begin faster because lab VMs may already be available when they open the activity.

#### Deploying or Scheduling Labs

1. In your course, open a TopoMojo lab activity and select **Manage Deployments**.

    ![Manage Deployments button on TopoMojo plugin tab in Moodle](img/manage-deployments-button.png)

2. Select the students to deploy for:

    - To deploy for all enrolled students, click **Select All**.
    - To target a subset, select individual users from the list or filter by role. For example, filter by role to deploy only for students and exclude teaching assistants and teachers.

3. Choose how to deploy:

    - To start deploying immediately, click **Deploy Selected Now**.
    - To deploy at a future time, click **Schedule Selected**, then choose the date and time to begin deployment.

    ![Schedule Selected dialog showing deployment time and batch size options](img/schedule-selected.png)

4. Set the batch size based on your infrastructure's capacity to handle simultaneous deployments.

    The batch size controls how many gamespaces deploy at the same time. Use a batch size that matches your infrastructure capacity.

    Labs with many VMs usually require a smaller batch size. Environments with more available hypervisor resources may support a larger batch size.

    **Choosing a batch size:** Deploying too many labs at once can overwhelm infrastructure and cause unexpected behavior. Consider the number of VMs per lab and the available hypervisor hosts when choosing a batch size.

#### Monitoring Deployment Status

Manage Deployments updates automatically while deployments are in progress. The table shows each lab's status, its current or last gamespace ID, and its scheduled time when applicable.

| Status | Meaning |
| ------ | ------- |
| Active | Lab deployed successfully |
| Pending | Lab is starting up |
| Scheduled | Lab will deploy at the listed scheduled time |
| Failed | Lab deployment did not complete successfully |

For a failed lab, the help icon next to **Failed** shows why. *HTTP 403* means TopoMojo refused Moodle's TopoMojo account. The account must be able to use the workspace, and on TopoMojo 2.13.0 or later it must have the TopoMojo **Administrator** role (see [Requirements](#requirements)).

![Deployment status page showing pending, active, and scheduled labs with gamespace IDs and scheduled times](img/deployment-status.png)

> **Note:** **Scheduled Time** is when the lab begins deploying, not when it becomes available to students. Large labs may take several minutes to start after the scheduled time.

## License

TopoMojo Plugin for Moodle

Copyright 2024 Carnegie Mellon University.

NO WARRANTY. THIS CARNEGIE MELLON UNIVERSITY AND SOFTWARE ENGINEERING INSTITUTE MATERIAL IS FURNISHED ON AN "AS-IS" BASIS.
CARNEGIE MELLON UNIVERSITY MAKES NO WARRANTIES OF ANY KIND, EITHER EXPRESSED OR IMPLIED, AS TO ANY MATTER INCLUDING, BUT NOT LIMITED TO,
WARRANTY OF FITNESS FOR PURPOSE OR MERCHANTABILITY, EXCLUSIVITY, OR RESULTS OBTAINED FROM USE OF THE MATERIAL.
CARNEGIE MELLON UNIVERSITY DOES NOT MAKE ANY WARRANTY OF ANY KIND WITH RESPECT TO FREEDOM FROM PATENT, TRADEMARK, OR COPYRIGHT INFRINGEMENT.
Licensed under a GNU GENERAL PUBLIC LICENSE - Version 3, 29 June 2007-style license, please see license.txt or contact permission@sei.cmu.edu for full
terms.

[DISTRIBUTION STATEMENT A] This material has been approved for public release and unlimited distribution.
Please see Copyright notice for non-US Government use and distribution.

This Software includes and/or makes use of Third-Party Software each subject to its own license.

DM24-1175
