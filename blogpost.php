<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/Parsedown.php';

function encrypt_email($email) {
    $key = "SXj4Kkqyno2CX1ud3Dswc/d8/jTvF1e52deTC0S94pY=";
    return openssl_encrypt($email, 'AES-128-ECB', $key);
}

function decrypt_email($enc) {
    $key = "SXj4Kkqyno2CX1ud3Dswc/d8/jTvF1e52deTC0S94pY=";
    return openssl_decrypt($enc, 'AES-128-ECB', $key);
}

// e-mail sent to user
function build_comment_email($comment, $post_title, $post_url) {
    $msg = "Your comment on dextropol.xyz has been approved\n\n";
    $msg .= "Post: $post_title\n\n";
    $msg .= "Thank you for your comment!\n";
    $msg .= "\"" . $comment['comment'] . "\"\n\n";

    if (!empty($comment['reply'])) {
        $msg .= "Reply from author:\n";
        $msg .= "\"" . $comment['reply'] . "\"\n\n";
    }

    $msg .= "View it here:\n$post_url\n";
    $msg .= "-- M. L. Mayaan-Baruch";

    return $msg;
}


$slug = isset($_GET['post']) ? basename($_GET['post']) : '';
$blogDir = __DIR__ . "/blogs/";
$file = $blogDir . $slug . ".md";

if ($slug === "" || !file_exists($file)) {
    echo "<p>Post not found.</p>";
    return;
}

$markdown = file_get_contents($file);


$allFiles = glob($blogDir . "*.md");

usort($allFiles, function ($a, $b) {
    return strcmp($b, $a);
});

$currentIndex = array_search($file, $allFiles);

$prevPost = null;
$nextPost = null;

if ($currentIndex !== false) {
    if (isset($allFiles[$currentIndex + 1])) {
        $prevPost = basename($allFiles[$currentIndex + 1], ".md");
    }
    if (isset($allFiles[$currentIndex - 1])) {
        $nextPost = basename($allFiles[$currentIndex - 1], ".md");
    }
}

$category = "";
$tags = "";

if (preg_match('/BLOG_CATEGORY:(.*)/', $markdown, $match)) {
    $category = trim($match[1]);
    $markdown = str_replace($match[0], "", $markdown);
}

if (preg_match('/SUBSTACK:(.*)/', $markdown, $match)) {
    $tags = trim($match[1]);
    $markdown = str_replace($match[0], "", $markdown);
}

preg_match('/^#\s+(.*)/m', $markdown, $titleMatch);
$title = $titleMatch[1] ?? "Untitled";


$date = "";

if (preg_match('/blog_(\d{4})_(\d{2})_(\d{2})/', $slug, $dateMatch)) {
    $d = DateTime::createFromFormat(
        'Y_m_d',
        $dateMatch[1] . "_" . $dateMatch[2] . "_" . $dateMatch[3]
    );
    if ($d) {
        $date = $d->format("l j. F, Y");
    }
}

$markdown = preg_replace('/^#\s+.*\n/', '', $markdown);

$Parsedown = new Parsedown();
$html = $Parsedown->text($markdown);


echo "<div class='blog-post'>";
echo "<div class='corner-br'></div>";

echo "<h1>$title</h1>";

if ($date !== "") {
    echo "<p class='blog-date'>Posted $date</p>";
}

if ($category !== "") {
    $categoryURL = urlencode($category);

    echo "<p>
    Category:
    <a href='index.php?site=blog&category=$categoryURL'>$category</a>
    </p>";
}

echo "<p><a href='index.php?site=blog'>◄ BACK TO BLOG</a></p>";

echo $html;


function getPostTitle($filepath) {
    $md = file_get_contents($filepath);
    if (preg_match('/^#\s+(.*)/m', $md, $m)) {
        return trim($m[1]);
    }
    return "Untitled";
}

echo "<hr><div class='post-nav'>";

if ($prevPost) {

    $prevFile = $blogDir . $prevPost . ".md";
    $prevTitle = getPostTitle($prevFile);
    $prevTitle = strtoupper($prevTitle);

    echo "<div style='float:left;width:50%;'>
            <a href='index.php?site=blogpost&post=$prevPost'>
                ← $prevTitle
            </a>
          </div>";
}
if ($nextPost) {

    $nextFile = $blogDir . $nextPost . ".md";
    $nextTitle = getPostTitle($nextFile);
    $nextTitle = strtoupper($nextTitle);

    echo "<div style='float:right;width:50%;text-align:right;'>
            <a href='index.php?site=blogpost&post=$nextPost'>
                $nextTitle →
            </a>
          </div>";
}

echo "</div>";
echo "<div style='clear:both;'></div>";
?>

<br>

<p><small style="color: #999999 !important;">
        Licensed under <a href="https://creativecommons.org/licenses/by-sa/4.0/">Creative Commons Attribution-ShareAlike 4.0 International (CC-BY-SA-4.0)</a> - You are free to share and adapt the works in this blog, even commercially. The licensor cannot revoke these freedoms as long as you follow the license terms. You must give appropriate credit, provide a link to the license, and indicate if changes were made. You may do so in any reasonable manner, but not in any way that suggests the licensor endorses you or your use. If you remix, transform, or build upon the material, you must distribute your contributions under the same license as the original.
    </small></p>

<?php
echo "</div>";

$commentsDir = __DIR__ . "/comments/";
$rateDir = __DIR__ . "/comment-rate/";

$commentsFile = $commentsDir . $slug . ".json";

if (!file_exists($commentsDir)) {
    mkdir($commentsDir, 0755, true);
}

if (!file_exists($rateDir)) {
    mkdir($rateDir, 0755, true);
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

$rateFile = $rateDir . md5($ip) . ".json";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_submit'])) {

    if (!empty($_POST['website'])) {
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if (strlen($comment) > 2000) {
        echo "<p style='color:red;'>Comment too long.</p>";
        return;
    }

    if ($name && $email && $comment && filter_var($email, FILTER_VALIDATE_EMAIL)) {

        if (file_exists($rateFile)) {

            $last = json_decode(file_get_contents($rateFile), true);

            if ($last && time() - $last['time'] < 120) {

                echo "<p style='color:red;'>Please wait before posting again.</p>";
                return;
            }
        }

        file_put_contents($rateFile, json_encode(["time" => time()]), LOCK_EX);

        $emailHash = hash('sha256', strtolower($email));

        $newComment = [
            "approved" => 0,
            "notified" => 0,
            "name" => htmlspecialchars(strip_tags($name)),
            "email_hash" => $emailHash,
            "email_enc" => encrypt_email($email),
            "comment" => htmlspecialchars(strip_tags($comment)),
            "date" => date("Y-m-d H:i")
        ];

        $comments = [];

        if (file_exists($commentsFile)) {
            $comments = json_decode(file_get_contents($commentsFile), true) ?? [];
        }

        $comments[] = $newComment;

        file_put_contents(
                $commentsFile,
                json_encode($comments, JSON_PRETTY_PRINT),
                LOCK_EX
        );

        @mail("mathiaslolkmagn@gmail.com", "New blog comment awaiting approval", "New comment submitted.");

        echo "<p style='color:lightgreen;'>Comment submitted for approval.</p>";
    }
}
?>

<div class="blog-comments-section">

<?php

$commentCount = 0;

if (file_exists($commentsFile)) {

    $comments = json_decode(file_get_contents($commentsFile), true);

    if ($comments) {

        foreach ($comments as $c) {

            if (($c['approved'] ?? 0) == 1) {
                $commentCount++;
            }

        }

    }

}

?>

<h3>Comments (<?php echo $commentCount; ?>)</h3>
<br>

<?php

if (file_exists($commentsFile)) {

    $comments = json_decode(file_get_contents($commentsFile), true);

    $updated = false;

    if ($comments) {

        foreach ($comments as &$c) {

            if (($c['approved'] ?? 0) == 1 && ($c['notified'] ?? 0) == 0) {

                if (!empty($c['email_enc'])) {

                    $email = decrypt_email($c['email_enc']);

                    if ($email) {

                        $post_url = "https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

                        $message = build_comment_email($c, $title, $post_url);

                        @mail($email, "Your comment was approved", $message);
                    }
                }

                $c['notified'] = 1;
                $updated = true;
            }
        }

        unset($c);

        if ($updated) {
            file_put_contents($commentsFile, json_encode($comments, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }
}


$hasComments = false;

if (file_exists($commentsFile)) {

    $comments = json_decode(file_get_contents($commentsFile), true);

    if ($comments) {

        foreach (array_reverse($comments) as $c) {

            if (($c['approved'] ?? 0) == 1) {

                $hasComments = true;

                echo "<div class='blog-comment'>";

                echo "<span id='orangestar'>✷</span> <strong>{$c['name']}</strong> ";
                echo "<span style='color:#888;'>({$c['date']})</span>";

                echo "<p>{$c['comment']}</p>";

                if (!empty($c['reply'])) {

                    $reply = htmlspecialchars($c['reply']);

                    echo "<div class='blog-comment-reply'>";
                    echo "<p>$reply</p>";
                    echo "</div>";
                }

                echo "</div>";
            }
        }
    }
}

if (!$hasComments) {
    echo "<div class='blog-comment'>";
    echo "<p style='color:#888;'>No comments yet.</p>";
    echo "</div>";
}

$formTime = intval($_POST['comment_time'] ?? 0);

if (time() - $formTime < 5) {
    exit;
}
?>

<h3> <br>Leave your comment</h3>

<form method="post" class="blog-comment-form">

    <input type="text" name="website" style="display:none">

    <p>
        Display name<br>
        <input type="text" name="name" required>
    </p>

    <p>
        E-mail (not published)<br>
        <input type="email" name="email" required>
    </p>

    <p>
        Your comment<br>
        <textarea name="comment" rows="6" required></textarea>
    </p>

    <input type="hidden" name="comment_time" value="<?php echo time(); ?>">
    <br>

    <p><small style="color: #999999 !important;">
       <b>You will receive an e-mail once your comment has been approved.</b> All comments must be approved. Once a comment has been posted, it can not be deleted by the user. Please exercise common sense, follow applicable laws, and communicate clearly. Comments containing swear words, blasphemy, and related content may be censored before publication. No additional edits will ever be made to comments.
    </small></p>

    <br>

    <p>
        <button style="margin-bottom:20px;" type="submit" name="comment_submit">Post Comment</button>
    </p>

    <br>
</form>

<div id="lightbox">
    <img src="">
    <p id="lightbox-caption"></p>
</div>
</div>

<script>

document.addEventListener("DOMContentLoaded", function () {

    const lightbox = document.getElementById("lightbox");
    const lightboxImg = lightbox.querySelector("img");
    const caption = document.getElementById("lightbox-caption");

    document.querySelectorAll(".blog-post img").forEach(img => {

        img.addEventListener("click", function () {

            lightbox.style.display = "flex";
            lightboxImg.src = this.src;

            let file = this.src.split('/').pop();
            let name = file.split('.')[0];

            caption.textContent =
                name.replace(/[_-]/g, " ").toUpperCase();

        });

    });

    lightbox.addEventListener("click", function () {
        lightbox.style.display = "none";
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            lightbox.style.display = "none";
        }
    });

});

</script>
