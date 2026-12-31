<a id="readme-top"></a>

<!-- PROJECT HEADER -->
<div align="center">
  <h3 align="center">SGC Musical</h3>

  <p align="center">
    A music catalogue with uploads, private content, reviews and an administration area
    <br />
    <a href="#about-the-project"><strong>Explore the Documentation »</strong></a>
    <br />
    <br />
    <a href="https://github.com/belarminooO/sgc-musical/issues">Report Bug</a>
    ·
    <a href="https://github.com/belarminooO/sgc-musical/issues">Request Feature</a>
  </p>
</div>

<!-- TABLE OF CONTENTS -->
<details>
  <summary>Table of Contents</summary>
  <ol>
    <li>
      <a href="#about-the-project">About The Project</a>
      <ul>
        <li><a href="#built-with">Built With</a></li>
        <li><a href="#features--key-highlights">Features & Key Highlights</a></li>
      </ul>
    </li>
    <li><a href="#architecture">Architecture</a></li>
    <li><a href="#user-roles">User Roles</a></li>
    <li><a href="#database-model">Database Model</a></li>
    <li><a href="#lessons-learned">Lessons Learned</a></li>
    <li>
      <a href="#getting-started">Getting Started</a>
      <ul>
        <li><a href="#prerequisites">Prerequisites</a></li>
        <li><a href="#installation--running-locally">Installation & Running Locally</a></li>
      </ul>
    </li>
    <li><a href="#usage">Usage</a></li>
    <li><a href="#contact">Contact</a></li>
    <li><a href="#acknowledgments">Acknowledgments</a></li>
  </ol>
</details>

---

<!-- ABOUT THE PROJECT -->
## About The Project

**SGC Musical** is a content management system for music: a place where authors publish songs and listeners discover, play and review them. Each song has its audio file, cover, artist, album, genre, categories, tags and lyrics, and its author decides whether it is public or only for registered users.

The project was developed from scratch in **2026** for the *Multimedia Systems for the Internet (Sistemas Multimédia para a Internet)* course at **[ISEL (Instituto Superior de Engenharia de Lisboa)](https://www.isel.pt/)**, in collaboration with [@migboss](https://github.com/migboss) and [@tiagochinita](https://github.com/tiagochinita).

It is written in plain PHP with MySQL, without a framework. This means that the project implements what a framework normally hides: sessions, roles, form tokens, file validation, e-mail activation and protected access to the files.

The platform has four levels of access. **Guests** browse the public catalogue, **users** also see private songs, write reviews and subscribe to categories, **authors** publish their own songs, and **administrators** manage accounts, categories and settings.

<div align="center">
  <a href="preview/demo.mp4"><img src="preview/demo.webp" alt="SGC Musical: login, catalogue, song page and upload" width="800"></a>
  <br>
  <a href="preview/demo.mp4">Click here to watch/download the video demo »</a>
</div>

### Built With

* ![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
* ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
* ![Apache](https://img.shields.io/badge/Apache-D22128?style=for-the-badge&logo=apache&logoColor=white)
* ![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
* ![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
* ![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css&logoColor=white)

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

### Features & Key Highlights

**Music Catalogue:** search by title, artist, genre, category or tag, with public and private songs.

<div align="center">
  <img src="preview/catalog.png" alt="Music catalogue" width="800">
  <br>
  <em>Music catalogue</em>
</div>

**Song Page:** audio player, details, categories, tags, lyrics from an external service, ratings and comments.

<div align="center">
  <img src="preview/song.png" alt="Song details" width="800">
  <br>
  <em>Song details</em>
</div>

**Publishing:** authors upload audio and covers, choose the visibility and manage their own content.

<div align="center">
  <table>
    <tr>
      <td align="center"><img src="preview/contents.png" alt="My content" width="390"><br><em>My content</em></td>
      <td align="center"><img src="preview/upload.png" alt="New song" width="390"><br><em>New song</em></td>
    </tr>
  </table>
</div>

**Subscriptions and Notifications:** users choose their favourite categories and receive an e-mail when a new song is published in them.

<div align="center">
  <img src="preview/subs.png" alt="Subscribed categories" width="800">
  <br>
  <em>Subscribed categories</em>
</div>

**Administration:** users, roles, categories, e-mail and database settings.

<div align="center">
  <table>
    <tr>
      <td align="center"><img src="preview/admin.png" alt="Administration panel" width="390"><br><em>Administration panel</em></td>
      <td align="center"><img src="preview/users.png" alt="Users and roles, with demo accounts" width="390"><br><em>Users and roles, with demo accounts</em></td>
    </tr>
  </table>
</div>

**Protected Accounts:** e-mail activation, CAPTCHA, hashed passwords and a token in every form that changes data.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- ARCHITECTURE -->
## Architecture

```mermaid
flowchart LR
    U[Browser] --> P[PHP pages]
    P --> A{Role and form token}
    A --> D[(MySQL)]
    A --> F[Uploaded files]
    P --> L[Lyrics API]
    P --> E[E-mail server]
```

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- USER ROLES -->
## User Roles

| Role | Permissions |
| --- | --- |
| Guest | Browse public songs |
| `utilizador` | Private songs, reviews and subscriptions |
| `simpatizante` | Also publish and manage own songs |
| `administrador` | Also manage users, categories and settings |

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- DATABASE MODEL -->
## Database Model

```mermaid
erDiagram
    users ||--o{ songs : publishes
    users ||--o{ categories : creates
    users ||--o{ reviews : writes
    users ||--o{ users-subscriptions : has
    artists ||--o{ songs : performs
    genres ||--o{ songs : classifies
    songs ||--o{ songs-categories : belongs
    categories ||--o{ songs-categories : groups
    categories ||--o{ users-subscriptions : notifies
    songs ||--o{ songs-meta : "is tagged by"
    songs ||--o{ reviews : receives
    users {
        int idUser PK
        varchar username UK
        varchar email UK
        varchar password "hash"
        enum role
        boolean active
    }
    songs {
        int idSong PK
        int idUser FK
        int idArtist FK
        int idGenre FK
        varchar title
        varchar audio
        varchar cover
        enum visibility
    }
    categories {
        int idCategory PK
        varchar nameCategory UK
        enum typeCategory
        int idUser FK
    }
    reviews {
        int idReview PK
        int idUser FK
        int idSong FK
        tinyint rating "1 to 5"
        text text
    }
```

The relations between songs and categories, and between users and categories, are many to many, so each one has its own table.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- LESSONS LEARNED -->
## Lessons Learned

* **Protected files:** audio and covers are sent by PHP after a permission check, and never directly from the folder.
* **Safe actions:** changes use POST with a CSRF token, so another site cannot trigger them.
* **Uploads need real checks:** the file type is read from the content and not from the name.
* **Hashes are secrets too:** a login must verify the password against the hash, and never accept the hash itself.
* **Check permissions on the server:** hiding a button is not protection, so each page confirms the role again.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- GETTING STARTED -->
## Getting Started

### Prerequisites

* PHP 8 with the `mysqli`, `gd`, `curl`, `fileinfo` and `simplexml` extensions
* Apache
* MySQL 8

### Installation & Running Locally

1. Clone the repository
   ```bash
   git clone https://github.com/belarminooO/sgc-musical.git
   cd sgc-musical
   ```
2. Place the project inside the document root of Apache.
3. Create the database
   ```bash
   mysql -u root -p < sql/create-tables.sql
   ```
4. Review the values in `sql/seed-admin-smtp.sql`, set your own administrator and e-mail account, and import the file.
5. Create `Config/.htconfig.xml` in the document root
   ```xml
   <Config>
     <DataBase>
       <host>localhost</host>
       <port>3306</port>
       <db>smi</db>
       <username>your_user</username>
       <password>your_password</password>
     </DataBase>
   </Config>
   ```
6. Run the tests, which do not need the database
   ```bash
   php tests/securityTest.php
   ```

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- USAGE -->
## Usage

1. Open `index.php` to browse the public songs.
2. Create an account and activate it with the link sent by e-mail.
3. Log in to see private songs, write reviews and subscribe to categories.
4. An administrator can promote an account so that it can publish songs.

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- CONTACT -->
## Contact

Belarmino Sacate

<img src="https://skillicons.dev/icons?i=linkedin" width="20" alt="LinkedIn"/> [LinkedIn Profile](https://www.linkedin.com/in/belarmino-sacate-1b830037b/)

<img src="https://skillicons.dev/icons?i=gmail" width="20" alt="Email"/> [belarmino.s.bs@gmail.com](mailto:belarmino.s.bs@gmail.com)

Project Link: [https://github.com/belarminooO/sgc-musical](https://github.com/belarminooO/sgc-musical)

<p align="right">(<a href="#readme-top">back to top</a>)</p>

---

<!-- ACKNOWLEDGMENTS -->
## Acknowledgments

* [ISEL (Instituto Superior de Engenharia de Lisboa)](https://www.isel.pt/)
* [PHPMailer](https://github.com/PHPMailer/PHPMailer)
* [Lyrics.ovh](https://lyrics.ovh/)

<p align="right">(<a href="#readme-top">back to top</a>)</p>
