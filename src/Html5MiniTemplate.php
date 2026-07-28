<?php

declare(strict_types=1);

namespace Pixelbrackets\Html5MiniTemplate;

class Html5MiniTemplate
{
    /**
     * The HTML5 template
     */
    protected string $markup = '';

    /**
     * Stylesheet preselection
     *
     * @var array<string, string>
     */
    protected array $listOfStylesheets = [
        'barebone' => 'https://cdn.jsdelivr.net/gh/pixelbrackets/barebone-stylesheet@1.2/dist/barebone.min.css',
        'bootstrap' => 'https://cdn.jsdelivr.net/gh/twbs/bootstrap@5.3/dist/css/bootstrap.min.css',
        'example' => '/assets/css/stylesheet.css?v=1',
        'gfm' => 'https://cdn.jsdelivr.net/gh/pixelbrackets/gfm-stylesheet@1.1/dist/gfm.min.css',
        'milligram' => 'https://cdn.jsdelivr.net/gh/milligram/milligram@1.4/dist/milligram.min.css',
        'minicss' => 'https://cdn.jsdelivr.net/gh/Chalarangelo/mini.css@3.0/dist/mini-default.min.css',
        'mui' => 'https://cdn.jsdelivr.net/gh/muicss/mui@0.10/packages/cdn/css/mui.min.css',
        'mvp' => 'https://cdn.jsdelivr.net/gh/andybrewer/mvp@1.17/mvp.css',
        'picnic' => 'https://cdn.jsdelivr.net/gh/franciscop/picnic@7.1/dist/picnic.min.css',
        'skeleton' => 'https://cdn.jsdelivr.net/gh/dhg/Skeleton@2.0.4/css/skeleton.css',
    ];

    /**
     * The document title
     */
    protected string $title = '';

    /**
     * The document language
     */
    protected string $language = '';

    /**
     * The linked stylesheet
     */
    protected string $stylesheet = '';

    /**
     * The stylesheet render type
     */
    protected string $stylesheetMode = self::STYLE_LINK;

    /**
     * Additional metadata in the document head
     */
    protected string $additionalMetadata = '';

    /**
     * The documents main content
     */
    protected ?string $content = null;

    public const STYLE_LINK = 'link';
    public const STYLE_INLINE = 'inline';

    /**
     * Mini Template
     *
     * @return void
     */
    public function __construct()
    {
        $this->markup = $this->getFileContent(__DIR__ . '/../resources/template.html');
    }

    /**
     * Process all changes like custom content
     *
     * @throws \RuntimeException
     */
    protected function parseMarkup(): string
    {
        $markup = $this->markup;
        $content = $this->content;

        // No message set = early return example template
        if ($content === null) {
            return self::getTemplate();
        }

        // Document language
        if ($this->language !== '') {
            $markup = preg_replace('/<html lang="(.*?)">/', '<html lang="' . htmlspecialchars($this->language) . '">', $markup);
        }

        // Title
        $title = $this->getTitle() ?: 'Untitled Document';
        $markup = preg_replace('/<title>(.*?)<\/title>/', '<title>' . htmlspecialchars($title) . '</title>', $markup);

        // Reuse title in meta description
        $markup = preg_replace('/<meta name="description" content="(.*?)">/', '<meta name="description" content="' . htmlspecialchars($title) . '">', $markup);

        // Stylesheet
        if ($this->stylesheetMode === self::STYLE_INLINE) {
            $styles = $this->getStylesheetContent();
            $stylesheet = ($styles) ? '<style>' . $styles . '</style>' : '';
        } else {
            $stylesheetUrl = $this->getStylesheetUrl();
            $stylesheet = ($stylesheetUrl) ? '<link rel="stylesheet" href="' . htmlspecialchars($stylesheetUrl) . '">' : '';
        }
        $markup = preg_replace('/<link rel="stylesheet" href="(.*?)">/', $stylesheet, $markup);

        // Additional Metadata
        $markup = preg_replace('/<\/head>/', $this->additionalMetadata . '</head>', $markup);

        // Content
        $markup = preg_replace('/<body>(.*?)<\/body>/is', '<body>' . $content . '</body>', $markup);

        // Catch any parsing errors
        if ($markup === null) {
            throw new \RuntimeException('Failed to parse template markup: ' . preg_last_error_msg());
        }

        // That's it
        return $markup;
    }

    /**
     * Wrap file_get_contents function and throw errors if needed
     *
     * @param string $file File-URI to read its content from
     * @throws \RuntimeException
     */
    protected function getFileContent(string $file): string
    {
        if (($content = file_get_contents($file)) === false) {
            throw new \RuntimeException('Can not access file to read its content');
        }
        return $content;
    }

    /**
     * Get markup of HTML5 document
     */
    public function getMarkup(): string
    {
        return $this->parseMarkup();
    }

    /**
     * Get example template
     *
     * @throws \RuntimeException
     */
    public static function getTemplate(): string
    {
        if (($content = file_get_contents(__DIR__ . '/../resources/template.html')) === false) {
            throw new \RuntimeException('Can not access file to read its content');
        }
        return $content;
    }

    /**
     * Set title
     *
     * @param string $title Set document title, description and header
     */
    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    /**
     * Get title
     */
    protected function getTitle(): string
    {
        if (false === empty($this->title)) {
            return $this->title;
        }

        // Fallback: First headline in document
        preg_match('/(?s)(?<=<h1>)(.+?)(?=<\/h1>)/', $this->content, $headline);
        return $headline[0] ?? '';
    }

    /**
     * Set language
     *
     * @param string $language Set document language, eg. »en« or »de«
     */
    public function setLanguage(string $language): self
    {
        $this->language = $language;
        return $this;
    }

    /**
     * Set stylesheet
     *
     * @param string $stylesheet Use keywords for one of the preselected stylesheets
     * (see $listOfStylesheets, eg. »skeleton«), an empty string to remove the
     * style tag or the URL to any other existing stylesheet (eg. »/styles.css«)
     */
    public function setStylesheet(string $stylesheet): self
    {
        $this->stylesheet = $stylesheet;
        return $this;
    }

    /**
     * Set stylesheet render mode.
     *
     * Html5MiniTemplate::STYLE_LINK: The given stylesheet URL is wrapped in a
     * LINK-tag.
     *
     * Html5MiniTemplate::STYLE_INLINE: The given stylesheet URL is fetched and
     * its content rendered inline in a STYLE-tag.
     *
     * @param string $mode Set render mode, either Html5MiniTemplate::STYLE_LINK or Html5MiniTemplate::STYLE_INLINE
     */
    public function setStylesheetMode(string $mode): self
    {
        $this->stylesheetMode = $mode;
        return $this;
    }

    /**
     * Get stylesheet URL
     */
    protected function getStylesheetUrl(): string
    {
        return $this->listOfStylesheets[$this->stylesheet] ?? $this->stylesheet;
    }

    /**
     * Get stylesheet content and cache it in filesystem
     */
    protected function getStylesheetContent(): string
    {
        $stylesheetUrl = $this->getStylesheetUrl();

        // Try to get a cached version first
        $cachefile = sys_get_temp_dir() . '/' . md5($stylesheetUrl) . '.css';
        if (file_exists($cachefile) && (filemtime($cachefile) > (time() - 86400))) { // 1 day
            return $this->getFileContent($cachefile);
        }

        try {
            $stylesheetContent = $this->getFileContent($stylesheetUrl) ?: '';
            // Cache the file
            file_put_contents($cachefile, $stylesheetContent, LOCK_EX);
        } catch (\Exception $e) {
            // Catch exception if resource is not reachable
            $stylesheetContent = '';
        }

        return $stylesheetContent;
    }

    /**
     * Set any additional metadata like metatags or link references.
     *
     * @param string $metadata Additional metadata for document head
     */
    public function setAdditionalMetadata(string $metadata): self
    {
        $this->additionalMetadata = $metadata;
        return $this;
    }

    /**
     * Set markup for document body
     *
     * @param string $text Markup for document body
     */
    public function setContent(string $text): self
    {
        $this->content = $text;
        return $this;
    }
}
