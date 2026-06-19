<?php
/**
 * Jules Theme Generator for Hello Elementor
 */

// Configuration - User can change these in the UI or here
$config = [
    'api_url' => 'https://jules.google.com/api/v1/custom_theme', // Placeholder
    'api_key' => '',
];

$message = '';
$download_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $theme_name = $_POST['theme_name'] ?? 'Custom Hello Theme';
    $html_content = $_POST['html_content'] ?? '';

    // In a real scenario, we might handle file uploads for index.html as well
    if (isset($_FILES['html_file']) && $_FILES['html_file']['error'] === UPLOAD_ERR_OK) {
        $html_content = file_get_contents($_FILES['html_file']['tmp_name']);
    }

    if (empty($html_content)) {
        $message = "Please provide HTML content.";
    } else {
        // Path to base theme
        $base_theme_path = __DIR__ . '/assets/hello-elementor.zip';

        if (!file_exists($base_theme_path)) {
            $message = "Base theme not found at $base_theme_path";
        } else {
            // Prepare the prompt for Jules
            $prompt = "You are an expert WordPress and Elementor developer.
I am providing you with the 'Hello Elementor' base theme and an 'index.html' file.
Your task is to create a customized version of this theme named '$theme_name'.

Follow these strict requirements:
1. Resource Extraction:
   - Identify all CSS and JavaScript resources linked in the <head> and <body> of the provided index.html.
   - Update the theme's 'functions.php' to enqueue these resources.
   - Note: The theme will have a 'res/' directory. Assume all assets (images, fonts, etc.) currently referenced in index.html will be placed there by the user.
   - The enqueued paths should point to the WordPress root directory (e.g., site_url('/') . 'filename.css'), because of the activation hook described below.

2. Activation Hook:
   - In 'functions.php', add an 'after_switch_theme' hook.
   - This hook must copy all files and directories from the theme's 'res/' directory to the WordPress root directory (ABSPATH).

3. Elementor Widgets:
   - Parse the <body> of index.html. Every distinct section (e.g., <header>, <section>, <footer>) must be converted into a custom Elementor widget.
   - Each widget must be fully editable via Elementor controls (text, images, colors).
   - Widget names must include their order number from index.html (e.g., '1-header', '2-hero', '3-features', etc.).
   - Ensure all layout and styling from the original HTML section is preserved in the widget's output.

4. Theme Metadata:
   - Update 'style.css' with the new theme name: '$theme_name'.

Deliver the final result as a single ZIP file containing the customized theme.";

            // Send request to Jules API
            $api_url = $_POST['api_url'] ?? $config['api_url'];
            $ch = curl_init($api_url);

            $data = [
                'prompt' => $prompt,
                'index_html' => $html_content,
                'base_theme' => new CURLFile($base_theme_path),
                'api_key' => $config['api_key'] ?: ($_POST['api_key'] ?? '')
            ];

            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($http_code === 200 && !empty($response)) {
                // Assuming response is the ZIP file
                $filename = strtolower(str_replace(' ', '-', $theme_name)) . '-' . time() . '.zip';
                $save_path = __DIR__ . '/output/' . $filename;

                if (file_put_contents($save_path, $response)) {
                    $download_url = 'output/' . $filename;
                    $message = "Theme created successfully!";
                } else {
                    $message = "Failed to save the generated theme.";
                }
            } else {
                $message = "API Error: " . ($error ?: "HTTP $http_code. Response: " . substr($response, 0, 100));
                // For demonstration, since the API might not exist yet, we'll log what we tried to send
                error_log("Jules API Call failed. Data sent: " . json_encode($data));
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Jules Theme Generator</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 20px auto; line-height: 1.6; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: bold; }
        textarea, input[type="text"], input[type="file"] { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 20px; background: #0073aa; color: #fff; border: none; cursor: pointer; }
        .message { padding: 10px; margin: 10px 0; border: 1px solid #ccc; }
        .success { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        .options-section { border: 1px solid #ddd; padding: 15px; margin-top: 20px; background: #f9f9f9; }
    </style>
</head>
<body>
    <h1>Jules Theme Generator</h1>
    <p>Convert your HTML design into a customized Hello Elementor theme.</p>

    <?php if ($message): ?>
        <div class="message <?php echo $download_url ? 'success' : 'error'; ?>">
            <?php echo $message; ?>
            <?php if ($download_url): ?>
                <br><a href="<?php echo $download_url; ?>" download><strong>Download Your Theme</strong></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="theme_name">New Theme Name</label>
            <input type="text" id="theme_name" name="theme_name" value="My Customized Theme" required>
        </div>

        <div class="form-group">
            <label for="html_file">Upload index.html</label>
            <input type="file" id="html_file" name="html_file" accept=".html">
        </div>

        <div class="form-group">
            <label for="html_content">Or paste HTML source code here:</label>
            <textarea id="html_content" name="html_content" rows="10"></textarea>
        </div>

        <div class="options-section">
            <h3>Options & API Settings</h3>
            <div class="form-group">
                <label for="api_key">Jules API Key</label>
                <input type="text" id="api_key" name="api_key" placeholder="Enter your API key">
            </div>
            <div class="form-group">
                <label for="api_url">API Endpoint</label>
                <input type="text" id="api_url" name="api_url" value="<?php echo $config['api_url']; ?>">
            </div>
        </div>

        <div class="form-group" style="margin-top: 20px;">
            <button type="submit">Generate Theme with Jules</button>
        </div>
    </form>
</body>
</html>
