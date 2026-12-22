<?php

declare(strict_types=1);

namespace voku\helper;

/**
 * Class HtmlMin
 *
 * Inspired by:
 * - JS: https://github.com/kangax/html-minifier/blob/gh-pages/src/htmlminifier.js
 * - PHP: https://github.com/searchturbine/phpwee-php-minifier
 * - PHP: https://github.com/WyriHaximus/HtmlCompress
 * - PHP: https://github.com/zaininnari/html-minifier
 * - PHP: https://github.com/ampaze/PHP-HTML-Minifier
 * - Java: https://code.google.com/archive/p/htmlcompressor/
 *
 * Ideas:
 * - http://perfectionkills.com/optimizing-html/
 */
class HtmlMin implements HtmlMinInterface
{
    /**
     * @var string
     */
    private static $regExSpace = "/[ \t\f\r\n]{2,}|[\r\n]/";

    /**
     * @var string[]
     *
     * @psalm-var list<string>
     */
    private static $selfClosingTags = [
        'area',
        'base',
        'basefont',
        'br',
        'col',
        'command',
        'embed',
        'frame',
        'hr',
        'img',
        'input',
        'isindex',
        'keygen',
        'link',
        'meta',
        'param',
        'source',
        'track',
        'wbr',
    ];

    /**
     * @var string[]
     *
     * @psalm-var array<string, string>
     */
    private static $trimWhitespaceFromTags = [
        'article' => '',
        'br'      => '',
        'div'     => '',
        'footer'  => '',
        'hr'      => '',
        'nav'     => '',
        'p'       => '',
        'script'  => '',
    ];

    /**
     * @var array<string, string>
     */
    private static $inlineSpaceSensitiveTags = [
        'b'      => '',
        'em'     => '',
        'i'      => '',
        'strong' => '',
        'u'      => '',
    ];

    /**
     * @var array<string, string>
     */
    private static $booleanAttributes = [
        'allowfullscreen' => '',
        'async'           => '',
        'autofocus'       => '',
        'autoplay'        => '',
        'checked'         => '',
        'compact'         => '',
        'controls'        => '',
        'declare'         => '',
        'default'         => '',
        'defaultchecked'  => '',
        'defaultmuted'    => '',
        'defaultselected' => '',
        'defer'           => '',
        'disabled'        => '',
        'enabled'         => '',
        'formnovalidate'  => '',
        'hidden'          => '',
        'indeterminate'   => '',
        'inert'           => '',
        'ismap'           => '',
        'itemscope'       => '',
        'loop'            => '',
        'multiple'        => '',
        'muted'           => '',
        'nohref'          => '',
        'noresize'        => '',
        'noshade'         => '',
        'novalidate'      => '',
        'nowrap'          => '',
        'open'            => '',
        'pauseonexit'     => '',
        'readonly'        => '',
        'required'        => '',
        'reversed'        => '',
        'scoped'          => '',
        'seamless'        => '',
        'selected'        => '',
        'sortable'        => '',
        'truespeed'       => '',
        'typemustmatch'   => '',
        'visible'         => '',
    ];

    /**
     * @var list<string>
     */
    private static $skipTagsForRemoveWhitespace = [
        'code',
        'pre',
        'script',
        'style',
        'textarea',
    ];

    /**
     * @var array<int, string>
     */
    private $protectedChildNodes = [];

    /**
     * @var string
     */
    private $protectedChildNodesHelper = 'html-min--voku--saved-content';

    /**
     * @var bool
     */
    private $doOptimizeViaHtmlDomParser = true;

    /**
     * @var bool
     */
    private $doOptimizeAttributes = true;

    /**
     * @var bool
     */
    private $doRemoveComments = true;

    /**
     * @var bool
     */
    private $doRemoveCommentsOnly = false;

    /**
     * @var bool
     */
    private $doRemoveWhitespaceAroundTags = false;

    /**
     * @var bool
     */
    private $doRemoveOmittedQuotes = true;

    /**
     * @var bool
     */
    private $doRemoveOmittedHtmlTags = true;

    /**
     * @var bool
     */
    private $doRemoveHttpPrefixFromAttributes = false;

    /**
     * @var bool
     */
    private $doRemoveHttpsPrefixFromAttributes = false;

    /**
     * @var bool
     */
    private $doKeepHttpAndHttpsPrefixOnExternalAttributes = false;

    /**
     * @var bool
     */
    private $doMakeSameDomainsLinksRelative = false;

    /**
     * @var string[]
     */
    private $localDomains = [];

    /**
     * @var string[]
     */
    private $domainsToRemoveHttpPrefixFromAttributes = [
        'google.com',
        'google.de',
    ];

    /**
     * @var string[]
     */
    private $specialHtmlCommentsStaringWith = [];

    /**
     * @var string[]
     */
    private $specialHtmlCommentsEndingWith = [];

    /**
     * @var bool
     */
    private $doSortCssClassNames = true;

    /**
     * @var bool
     */
    private $doSortHtmlAttributes = true;

    /**
     * @var bool
     */
    private $doRemoveDeprecatedScriptCharsetAttribute = true;

    /**
     * @var bool
     */
    private $doRemoveDefaultAttributes = false;

    /**
     * @var bool
     */
    private $doRemoveDeprecatedAnchorName = true;

    /**
     * @var bool
     */
    private $doRemoveDeprecatedTypeFromStylesheetLink = true;

    /**
     * @var bool
     */
    private $doRemoveDeprecatedTypeFromStyleAndLinkTag = true;

    /**
     * @var bool
     */
    private $doRemoveDefaultMediaTypeFromStyleAndLinkTag = true;

    /**
     * @var bool
     */
    private $doRemoveDefaultTypeFromButton = false;

    /**
     * @var bool
     */
    private $doRemoveDeprecatedTypeFromScriptTag = true;

    /**
     * @var bool
     */
    private $doMinifyJavaScript = false;

    /**
     * @var bool
     */
    private $doRemoveValueFromEmptyInput = true;

    /**
     * @var bool
     */
    private $doRemoveEmptyAttributes = true;

    /**
     * @var bool
     */
    private $doRemoveDataAttributes = false;

    /**
     * @var bool
     */
    private $doSumUpWhitespace = true;

    /**
     * @var bool
     */
    private $doRemoveSpacesBetweenTags = false;

    /**
     * @var bool
     */
    private $keepBrokenHtml = false;

    /**
     * @var bool
     */
    private $withDocType = false;

    /**
     * @var HtmlMinDomObserverInterface[]|\SplObjectStorage
     *
     * @psalm-var \SplObjectStorage<HtmlMinDomObserverInterface, HtmlMinDomObserverInterface>
     */
    private $domLoopObservers;

    /**
     * @var int
     */
    private $protected_tags_counter = 0;

    /**
     * @var bool
     */
    private $isHTML4 = false;

    /**
     * @var bool
     */
    private $isXHTML = false;

    /**
     * @var string[]|null
     */
    private $templateLogicSyntaxInSpecialScriptTags;

    /**
     * @var string[]|null
     */
    private $specialScriptTags;

    /**
     * HtmlMin constructor.
     */
    public function __construct()
    {
        $this->domLoopObservers = new \SplObjectStorage();

        $this->attachObserverToTheDomLoop(new HtmlMinDomObserverOptimizeAttributes());
    }

    /**
     * @param HtmlMinDomObserverInterface $observer
     *
     * @return void
     */
    public function attachObserverToTheDomLoop(HtmlMinDomObserverInterface $observer)
    {
        $this->domLoopObservers->offsetSet($observer, $observer);
    }

    /**
     * @param bool $doOptimizeAttributes
     *
     * @return $this
     */
    public function doOptimizeAttributes(bool $doOptimizeAttributes = true): self
    {
        $this->doOptimizeAttributes = $doOptimizeAttributes;

        return $this;
    }

    /**
     * @param bool $doOptimizeViaHtmlDomParser
     *
     * @return $this
     */
    public function doOptimizeViaHtmlDomParser(bool $doOptimizeViaHtmlDomParser = true): self
    {
        $this->doOptimizeViaHtmlDomParser = $doOptimizeViaHtmlDomParser;

        return $this;
    }

    /**
     * @param bool $doRemoveComments
     *
     * @return $this
     */
    public function doRemoveComments(bool $doRemoveComments = true): self
    {
        $this->doRemoveComments = $doRemoveComments;

        return $this;
    }

    /**
     * @param bool $doRemoveCommentsOnly
     *
     * @return $this
     */
    public function doRemoveCommentsOnly(bool $doRemoveCommentsOnly = true): self
    {
        $this->doRemoveCommentsOnly = $doRemoveCommentsOnly;
        if ($doRemoveCommentsOnly) {
            $this->doRemoveComments = true;
        }

        return $this;
    }

    /**
     * @param bool $doRemoveDefaultAttributes
     *
     * @return $this
     */
    public function doRemoveDefaultAttributes(bool $doRemoveDefaultAttributes = true): self
    {
        $this->doRemoveDefaultAttributes = $doRemoveDefaultAttributes;

        return $this;
    }

    /**
     * @param bool $doRemoveDeprecatedAnchorName
     *
     * @return $this
     */
    public function doRemoveDeprecatedAnchorName(bool $doRemoveDeprecatedAnchorName = true): self
    {
        $this->doRemoveDeprecatedAnchorName = $doRemoveDeprecatedAnchorName;

        return $this;
    }

    /**
     * @param bool $doRemoveDeprecatedScriptCharsetAttribute
     *
     * @return $this
     */
    public function doRemoveDeprecatedScriptCharsetAttribute(bool $doRemoveDeprecatedScriptCharsetAttribute = true): self
    {
        $this->doRemoveDeprecatedScriptCharsetAttribute = $doRemoveDeprecatedScriptCharsetAttribute;

        return $this;
    }

    /**
     * @param bool $doRemoveDeprecatedTypeFromScriptTag
     *
     * @return $this
     */
    public function doRemoveDeprecatedTypeFromScriptTag(bool $doRemoveDeprecatedTypeFromScriptTag = true): self
    {
        $this->doRemoveDeprecatedTypeFromScriptTag = $doRemoveDeprecatedTypeFromScriptTag;

        return $this;
    }

    /**
     * @param bool $doMinifyJavaScript
     *
     * @return $this
     */
    public function doMinifyJavaScript(bool $doMinifyJavaScript = true): self
    {
        $this->doMinifyJavaScript = $doMinifyJavaScript;

        return $this;
    }

    /**
     * @param bool $doRemoveDeprecatedTypeFromStylesheetLink
     *
     * @return $this
     */
    public function doRemoveDeprecatedTypeFromStylesheetLink(bool $doRemoveDeprecatedTypeFromStylesheetLink = true): self
    {
        $this->doRemoveDeprecatedTypeFromStylesheetLink = $doRemoveDeprecatedTypeFromStylesheetLink;

        return $this;
    }

    /**
     * @param bool $doRemoveDeprecatedTypeFromStyleAndLinkTag
     *
     * @return $this
     */
    public function doRemoveDeprecatedTypeFromStyleAndLinkTag(bool $doRemoveDeprecatedTypeFromStyleAndLinkTag = true): self
    {
        $this->doRemoveDeprecatedTypeFromStyleAndLinkTag = $doRemoveDeprecatedTypeFromStyleAndLinkTag;

        return $this;
    }

    /**
     * @param bool $doRemoveDefaultMediaTypeFromStyleAndLinkTag
     *
     * @return $this
     */
    public function doRemoveDefaultMediaTypeFromStyleAndLinkTag(bool $doRemoveDefaultMediaTypeFromStyleAndLinkTag = true): self
    {
        $this->doRemoveDefaultMediaTypeFromStyleAndLinkTag = $doRemoveDefaultMediaTypeFromStyleAndLinkTag;

        return $this;
    }

    /**
     * @param bool $doRemoveDefaultTypeFromButton
     *
     * @return $this
     */
    public function doRemoveDefaultTypeFromButton(bool $doRemoveDefaultTypeFromButton = true): self
    {
        $this->doRemoveDefaultTypeFromButton = $doRemoveDefaultTypeFromButton;

        return $this;
    }

    /**
     * @param bool $doRemoveEmptyAttributes
     *
     * @return $this
     */
    public function doRemoveEmptyAttributes(bool $doRemoveEmptyAttributes = true): self
    {
        $this->doRemoveEmptyAttributes = $doRemoveEmptyAttributes;

        return $this;
    }

    /**
     * @param bool $doRemoveDataAttributes
     *
     * @return $this
     */
    public function doRemoveDataAttributes(bool $doRemoveDataAttributes = true): self
    {
        $this->doRemoveDataAttributes = $doRemoveDataAttributes;

        return $this;
    }

    /**
     * @param bool $doRemoveHttpPrefixFromAttributes
     *
     * @return $this
     */
    public function doRemoveHttpPrefixFromAttributes(bool $doRemoveHttpPrefixFromAttributes = true): self
    {
        $this->doRemoveHttpPrefixFromAttributes = $doRemoveHttpPrefixFromAttributes;

        return $this;
    }

    /**
     * @param bool $doRemoveHttpsPrefixFromAttributes
     *
     * @return $this
     */
    public function doRemoveHttpsPrefixFromAttributes(bool $doRemoveHttpsPrefixFromAttributes = true): self
    {
        $this->doRemoveHttpsPrefixFromAttributes = $doRemoveHttpsPrefixFromAttributes;

        return $this;
    }

    /**
     * @param bool $doKeepHttpAndHttpsPrefixOnExternalAttributes
     *
     * @return $this
     */
    public function doKeepHttpAndHttpsPrefixOnExternalAttributes(bool $doKeepHttpAndHttpsPrefixOnExternalAttributes = true): self
    {
        $this->doKeepHttpAndHttpsPrefixOnExternalAttributes = $doKeepHttpAndHttpsPrefixOnExternalAttributes;

        return $this;
    }

    /**
     * @param bool|string[] $doMakeSameDomainsLinksRelative
     *
     * @return $this
     */
    public function doMakeSameDomainsLinksRelative($doMakeSameDomainsLinksRelative = true): self
    {
        if (\is_array($doMakeSameDomainsLinksRelative)) {
            $this->setLocalDomains($doMakeSameDomainsLinksRelative);
            $this->doMakeSameDomainsLinksRelative = \count($this->localDomains) > 0;

            return $this;
        }

        $this->doMakeSameDomainsLinksRelative = (bool) $doMakeSameDomainsLinksRelative;

        return $this;
    }

    /**
     * @param string[] $localDomains
     *
     * @return $this
     */
    public function setLocalDomains(array $localDomains): self
    {
        /** @noinspection AlterInForeachInspection */
        foreach ($localDomains as &$localDomain) {
            $localDomain = \rtrim((string) \preg_replace('/(?:https?:)?\/\//i', '', $localDomain), '/');
        }

        $this->localDomains = $localDomains;

        return $this;
    }

    /**
     * @return string[]
     */
    public function getLocalDomains(): array
    {
        return $this->localDomains;
    }

    /**
     * @param bool $doRemoveOmittedHtmlTags
     *
     * @return $this
     */
    public function doRemoveOmittedHtmlTags(bool $doRemoveOmittedHtmlTags = true): self
    {
        $this->doRemoveOmittedHtmlTags = $doRemoveOmittedHtmlTags;

        return $this;
    }

    /**
     * @param bool $doRemoveOmittedQuotes
     *
     * @return $this
     */
    public function doRemoveOmittedQuotes(bool $doRemoveOmittedQuotes = true): self
    {
        $this->doRemoveOmittedQuotes = $doRemoveOmittedQuotes;

        return $this;
    }

    /**
     * @param bool $doRemoveSpacesBetweenTags
     *
     * @return $this
     */
    public function doRemoveSpacesBetweenTags(bool $doRemoveSpacesBetweenTags = true): self
    {
        $this->doRemoveSpacesBetweenTags = $doRemoveSpacesBetweenTags;

        return $this;
    }

    /**
     * @param bool $doRemoveValueFromEmptyInput
     *
     * @return $this
     */
    public function doRemoveValueFromEmptyInput(bool $doRemoveValueFromEmptyInput = true): self
    {
        $this->doRemoveValueFromEmptyInput = $doRemoveValueFromEmptyInput;

        return $this;
    }

    /**
     * @param bool $doRemoveWhitespaceAroundTags
     *
     * @return $this
     */
    public function doRemoveWhitespaceAroundTags(bool $doRemoveWhitespaceAroundTags = true): self
    {
        $this->doRemoveWhitespaceAroundTags = $doRemoveWhitespaceAroundTags;

        return $this;
    }

    /**
     * @param bool $doSortCssClassNames
     *
     * @return $this
     */
    public function doSortCssClassNames(bool $doSortCssClassNames = true): self
    {
        $this->doSortCssClassNames = $doSortCssClassNames;

        return $this;
    }

    /**
     * @param bool $doSortHtmlAttributes
     *
     * @return $this
     */
    public function doSortHtmlAttributes(bool $doSortHtmlAttributes = true): self
    {
        $this->doSortHtmlAttributes = $doSortHtmlAttributes;

        return $this;
    }

    /**
     * @param bool $doSumUpWhitespace
     *
     * @return $this
     */
    public function doSumUpWhitespace(bool $doSumUpWhitespace = true): self
    {
        $this->doSumUpWhitespace = $doSumUpWhitespace;

        return $this;
    }

    private function domNodeAttributesToString(\DOMNode $node): string
    {
        // Remove quotes around attribute values, when allowed (<p class="foo"> → <p class=foo>)
        $attr_str = '';
        if ($node->attributes !== null) {
            foreach ($node->attributes as $attribute) {
                $attr_str .= $attribute->name;

                if (
                    $this->doOptimizeAttributes
                    &&
                    isset(self::$booleanAttributes[$attribute->name])
                ) {
                    $attr_str .= ' ';

                    continue;
                }

                $attr_str .= '=';

                // http://www.whatwg.org/specs/web-apps/current-work/multipage/syntax.html#attributes-0
                $omit_quotes = $this->doRemoveOmittedQuotes
                               &&
                               $attribute->value !== ''
                               &&
                               // simple_html_dom v5 serializes <html ⚡> as <html SHDOM_GOOGLE_AMP="true">.
                               // libxml lowercases this attribute name to "shdom_google_amp". If we strip
                               // the quotes (producing shdom_google_amp=true), putReplacedBackToPreserveHtmlEntities
                               // cannot match the full "<html SHDOM_GOOGLE_AMP=\"true\"" pattern and the ⚡
                               // is never restored. Keep quotes for this specific token attribute.
                               \strtolower($attribute->name) !== 'shdom_google_amp'
                               &&
                               \strpos($attribute->name, ' ') === false
                               &&
                               \preg_match('/["\'=<>` \t\r\n\f]/', $attribute->value) === 0;

                $quoteTmp = '"';
                if (
                    !$omit_quotes
                    &&
                    \strpos($attribute->value, '"') !== false
                ) {
                    $quoteTmp = "'";
                }

                if (
                    $this->doOptimizeAttributes
                    &&
                    (
                        $attribute->name === 'srcset'
                        ||
                        $attribute->name === 'sizes'
                    )
                ) {
                    $attr_val = \preg_replace(self::$regExSpace, ' ', $attribute->value);
                } else {
                    $attr_val = $attribute->value;
                }

                $attr_str .= ($omit_quotes ? '' : $quoteTmp) . $attr_val . ($omit_quotes ? '' : $quoteTmp);
                $attr_str .= ' ';
            }
        }

        return \trim($attr_str);
    }

    /**
     * @param \DOMNode $node
     *
     * @return bool
     */
    private function domNodeClosingTagOptional(\DOMNode $node): bool
    {
        $tag_name = $node->nodeName;

        /** @var \DOMNode|null $parent_node - false-positive error from phpstan */
        $parent_node = $node->parentNode;

        if ($parent_node) {
            $parent_tag_name = $parent_node->nodeName;
        } else {
            $parent_tag_name = null;
        }

        $nextSibling = $this->getNextSiblingOfTypeDOMElement($node);
        $nextNode = $node->nextSibling;

        if (
            $tag_name === 'html'
            &&
            $parent_node instanceof \DOMDocument
        ) {
            return !$this->isCommentLikeNode($nextNode);
        }

        if (
            $tag_name === 'head'
            &&
            $parent_tag_name === 'html'
        ) {
            return !$this->isCommentLikeNode($nextNode)
                   &&
                   (
                       !$this->isAsciiWhitespaceTextNode($nextNode)
                       ||
                       $this->isIgnorableHtmlDirectChildWhitespace($nextNode)
                   );
        }

        if (
            $tag_name === 'body'
            &&
            $parent_tag_name === 'html'
        ) {
            return !$this->isCommentLikeNode($nextNode);
        }

        if (
            $tag_name === 'colgroup'
            ||
            $tag_name === 'caption'
        ) {
            return !$this->isCommentLikeNode($nextNode) && !$this->isAsciiWhitespaceTextNode($nextNode);
        }

        if (
            $this->hasPreservedInterTagWhitespaceAfter($node)
            &&
            \in_array(
                $tag_name,
                [
                    'dd',
                    'dt',
                    'li',
                    'optgroup',
                    'option',
                    'p',
                    'rp',
                    'rt',
                    'source',
                    'tbody',
                    'td',
                    'tfoot',
                    'th',
                    'thead',
                    'tr',
                ],
                true
            )
        ) {
            return false;
        }

        if (
            $tag_name === 'thead'
            &&
            $nextSibling instanceof \DOMElement
            &&
            (
                $nextSibling->tagName === 'tbody'
                ||
                $nextSibling->tagName === 'tfoot'
            )
        ) {
            return true;
        }

        if ($tag_name === 'tbody') {
            return $nextSibling === null
                   ||
                   (
                       $nextSibling instanceof \DOMElement
                       &&
                       (
                           $nextSibling->tagName === 'tbody'
                           ||
                           $nextSibling->tagName === 'tfoot'
                       )
                   );
        }

        if (
            $tag_name === 'tfoot'
            &&
            $nextSibling === null
        ) {
            return true;
        }

        return (
            $tag_name === 'li'
            &&
            (
                $nextSibling === null
                ||
                (
                    $nextSibling instanceof \DOMElement
                    &&
                    $nextSibling->tagName === 'li'
                )
            )
        )
       ||
        (
            $tag_name === 'optgroup'
            &&
            (
                $nextSibling === null
               ||
                (
                    $nextSibling instanceof \DOMElement
                    &&
                    (
                        $nextSibling->tagName === 'hr'
                        ||
                        $nextSibling->tagName === 'optgroup'
                    )
                )
            )
        )
        ||
        (
            $tag_name === 'rt'
            &&
            (
                $nextSibling === null
                ||
                (
                    $nextSibling instanceof \DOMElement
                    &&
                    (
                        $nextSibling->tagName === 'rp'
                        ||
                        $nextSibling->tagName === 'rt'
                    )
                )
            )
        )
       ||
        (
            $tag_name === 'rp'
            &&
            (
                $nextSibling === null
                ||
                (
                    $nextSibling instanceof \DOMElement
                    &&
                    (
                        $nextSibling->tagName === 'rp'
                        ||
                        $nextSibling->tagName === 'rt'
                    )
                )
            )
        )
       ||
       (
           $tag_name === 'tr'
           &&
           (
               $nextSibling === null
               ||
               (
                   $nextSibling instanceof \DOMElement
                   &&
                   $nextSibling->tagName === 'tr'
               )
           )
       )
       ||
       (
           $tag_name === 'source'
           &&
           (
               $parent_tag_name === 'audio'
               ||
               $parent_tag_name === 'video'
               ||
               $parent_tag_name === 'picture'
               ||
               $parent_tag_name === 'source'
           )
           &&
           (
               $nextSibling === null
               ||
               (
                   $nextSibling instanceof \DOMElement
                   &&
                   $nextSibling->tagName === 'source'
               )
           )
       )
       ||
       (
           (
               $tag_name === 'td'
               ||
               $tag_name === 'th'
           )
           &&
           (
               $nextSibling === null
               ||
               (
                   $nextSibling instanceof \DOMElement
                   &&
                   (
                       $nextSibling->tagName === 'td'
                       ||
                       $nextSibling->tagName === 'th'
                   )
               )
           )
       )
       ||
       (
           (
               $tag_name === 'dd'
               ||
               $tag_name === 'dt'
           )
           &&
           (
               $nextSibling === null
               ||
               (
                   $nextSibling instanceof \DOMElement
                   &&
                   (
                       $nextSibling->tagName === 'dd'
                       ||
                       $nextSibling->tagName === 'dt'
                   )
               )
           )
       )
       ||
       (
           $tag_name === 'option'
           &&
           (
               $nextSibling === null
               ||
                (
                    $nextSibling instanceof \DOMElement
                    &&
                    (
                        $nextSibling->tagName === 'hr'
                        ||
                        $nextSibling->tagName === 'option'
                        ||
                        $nextSibling->tagName === 'optgroup'
                    )
                )
           )
       )
       ||
       (
           $tag_name === 'p'
           &&
           (
               (
                   $nextSibling === null
                   &&
                   $node->parentNode !== null
                   &&
                   !\in_array(
                       $node->parentNode->nodeName,
                       [
                           'a',
                           'audio',
                           'del',
                           'ins',
                           'map',
                           'noscript',
                           'video',
                        ],
                       true
                   )
                   &&
                   \strpos($node->parentNode->nodeName, '-') === false
               )
               ||
               (
                   $nextSibling instanceof \DOMElement
                   &&
                   \in_array(
                       $nextSibling->tagName,
                       [
                           'address',
                           'article',
                           'aside',
                           'blockquote',
                           'details',
                           'dialog',
                           'div',
                           'dl',
                           'fieldset',
                           'figcaption',
                           'figure',
                           'footer',
                           'form',
                           'h1',
                          'h2',
                          'h3',
                          'h4',
                          'h5',
                          'h6',
                           'header',
                           'hgroup',
                           'hr',
                           'main',
                           'menu',
                           'nav',
                           'ol',
                           'p',
                           'pre',
                           'search',
                           'section',
                           'table',
                           'ul',
                       ],
                       true
                   )
               )
           )
       );
    }

    /**
     * @param \DOMNode $node
     *
     * @return bool
     */
    private function domNodeOpeningTagOptional(\DOMNode $node): bool
    {
        if (
            !($node instanceof \DOMElement)
            ||
            $node->hasAttributes()
        ) {
            return false;
        }

        /** @var \DOMNode|null $parent_node - false-positive error from phpstan */
        $parent_node = $node->parentNode;
        $parent_tag_name = $parent_node ? $parent_node->nodeName : null;
        $firstChild = $node->firstChild;
        $previousSibling = $node->previousSibling;

        if (
            $node->tagName === 'html'
            &&
            $parent_node instanceof \DOMDocument
        ) {
            return !$this->isCommentLikeNode($firstChild);
        }

        if (
            $node->tagName === 'head'
            &&
            $parent_tag_name === 'html'
        ) {
            return $firstChild === null
                   ||
                   (
                       $firstChild instanceof \DOMElement
                       &&
                       !$this->isCommentLikeNode($firstChild)
                   );
        }

        if (
            $node->tagName === 'body'
            &&
            $parent_tag_name === 'html'
        ) {
            if ($firstChild === null) {
                return true;
            }

            if ($this->isCommentLikeNode($firstChild)) {
                return false;
            }

            if ($firstChild instanceof \DOMText) {
                return !$this->startsWithAsciiWhitespace($firstChild);
            }

            return !\in_array(
                $firstChild->nodeName,
                [
                    'meta',
                    'link',
                    'noscript',
                    'script',
                    'style',
                    'template',
                ],
                true
            );
        }

        if (
            $node->tagName === 'colgroup'
            &&
            $parent_tag_name === 'table'
        ) {
            if (
                $this->hasPreservedInterTagWhitespaceBefore($node)
                ||
                $this->isCommentLikeNode($previousSibling)
            ) {
                return false;
            }

            return $firstChild instanceof \DOMElement
                   &&
                   $firstChild->tagName === 'col'
                   &&
                   $this->domNodeClosingTagOptional($node)
                   &&
                   !(
                       $previousSibling instanceof \DOMElement
                       &&
                       $previousSibling->tagName === 'colgroup'
                       &&
                       $this->domNodeClosingTagOptional($previousSibling)
                   );
        }

        if (
            $node->tagName === 'tbody'
            &&
            $parent_tag_name === 'table'
        ) {
            if (
                $this->hasPreservedInterTagWhitespaceBefore($node)
                ||
                $this->isCommentLikeNode($previousSibling)
            ) {
                return false;
            }

            return $firstChild instanceof \DOMElement
                   &&
                   $firstChild->tagName === 'tr'
                   &&
                   $this->domNodeClosingTagOptional($node)
                   &&
                   !(
                       $previousSibling instanceof \DOMElement
                       &&
                       \in_array(
                           $previousSibling->tagName,
                           [
                               'tbody',
                               'thead',
                               'tfoot',
                           ],
                           true
                       )
                       &&
                       $this->domNodeClosingTagOptional($previousSibling)
                   );
        }

        return false;
    }

    protected function domNodeToString(\DOMNode $node): string
    {
        // init
        $html = '';
        $emptyStringTmp = '';

        foreach ($node->childNodes as $child) {
            if ($emptyStringTmp === 'is_empty') {
                $emptyStringTmp = 'last_was_empty';
            } else {
                $emptyStringTmp = '';
            }

            if ($child instanceof \DOMElement) {
                $omitOpeningTag = $this->doRemoveOmittedHtmlTags
                                  &&
                                  !$this->isHTML4
                                  &&
                                  !$this->isXHTML
                                  &&
                                  $this->domNodeOpeningTagOptional($child);

                if (!$omitOpeningTag) {
                    $html .= \rtrim('<' . $child->tagName . ' ' . $this->domNodeAttributesToString($child)) . '>';
                }

                $html .= $this->domNodeToString($child);

                if (
                    !(
                        $this->doRemoveOmittedHtmlTags
                        &&
                        !$this->isHTML4
                        &&
                        !$this->isXHTML
                        &&
                        $this->domNodeClosingTagOptional($child)
                    )
                ) {
                    $html .= '</' . $child->tagName . '>';
                }

                if (!$this->doRemoveWhitespaceAroundTags) {
                    /** @var \DOMText|null $nextSiblingTmp - false-positive error from phpstan */
                    $nextSiblingTmp = $child->nextSibling;
                    if (
                        $nextSiblingTmp instanceof \DOMText
                        &&
                        $nextSiblingTmp->wholeText === ' '
                    ) {
                        if ($this->isIgnorableWhitespaceTextNode($nextSiblingTmp)) {
                            continue;
                        }

                        if (
                            $emptyStringTmp !== 'last_was_empty'
                            &&
                            \substr($html, -1) !== ' '
                        ) {
                            $html = \rtrim($html);

                            if (
                                $child->parentNode
                                &&
                                $child->parentNode->nodeName !== 'head'
                            ) {
                                $html .= ' ';
                            }
                        }
                        $emptyStringTmp = 'is_empty';
                    }
                }
            } elseif ($child instanceof \DOMText) {
                if ($this->isIgnorableWhitespaceTextNode($child)) {
                    continue;
                }

                if ($child->isElementContentWhitespace()) {
                    if (
                        (
                            $child->previousSibling !== null
                            &&
                            $child->nextSibling !== null
                        )
                        ||
                        (
                            $child->wholeText === ' '
                            &&
                            $child->previousSibling === null
                            &&
                            $child->nextSibling !== null
                            &&
                            $child->parentNode instanceof \DOMElement
                            &&
                            isset(self::$inlineSpaceSensitiveTags[$child->parentNode->tagName])
                        )
                    ) {
                        if (
                            (
                                $child->wholeText
                                &&
                                \strpos($child->wholeText, ' ') !== false
                            )
                            ||
                            (
                                $emptyStringTmp !== 'last_was_empty'
                                &&
                                \substr($html, -1) !== ' '
                            )
                        ) {
                            $html = \rtrim($html);

                            if (
                                $child->parentNode
                                &&
                                $child->parentNode->nodeName !== 'head'
                            ) {
                                $html .= ' ';
                            }
                        }
                        $emptyStringTmp = 'is_empty';
                    }
                } else {
                    $html .= $child->wholeText;
                }
            } elseif ($child instanceof \DOMComment) {
                $html .= '<!--' . $child->textContent . '-->';
            }
        }

        return $html;
    }

    /**
     * @param \DOMNode|null $node
     *
     * @return bool
     */
    private function isAsciiWhitespaceTextNode(?\DOMNode $node): bool
    {
        return $node instanceof \DOMText && (bool) \preg_match('/^[\t\n\f\r ]+$/', $node->textContent);
    }

    /**
     * @param \DOMNode|null $node
     *
     * @return bool
     */
    private function isIgnorableWhitespaceTextNode(?\DOMNode $node): bool
    {
        return $this->isIgnorableHtmlDirectChildWhitespace($node)
               ||
               $this->isWhitespaceBetweenMediaSources($node);
    }

    /**
     * Whitespace between two "<source>" / "<track>" elements of a media element is never rendered.
     *
     * Older libxml versions nested these void elements into each other, so there was no such text node;
     * libxml >= 2.14 (HTML5 tokenizer) keeps them as siblings with the whitespace in between.
     *
     * @param \DOMNode|null $node
     *
     * @return bool
     */
    private function isWhitespaceBetweenMediaSources(?\DOMNode $node): bool
    {
        if (
            !$this->isAsciiWhitespaceTextNode($node)
            ||
            $node === null
            ||
            !$node->parentNode instanceof \DOMElement
            ||
            !\in_array($node->parentNode->tagName, ['audio', 'video', 'picture'], true)
        ) {
            return false;
        }

        $previousSibling = $node->previousSibling;
        $nextSibling = $node->nextSibling;

        return $previousSibling instanceof \DOMElement
               &&
               \in_array($previousSibling->tagName, ['source', 'track'], true)
               &&
               $nextSibling instanceof \DOMElement
               &&
               \in_array($nextSibling->tagName, ['source', 'track'], true);
    }

    /**
     * @param \DOMNode|null $node
     *
     * @return bool
     */
    private function isIgnorableHtmlDirectChildWhitespace(?\DOMNode $node): bool
    {
        return $this->isAsciiWhitespaceTextNode($node)
               &&
               $node !== null
               &&
               $node->parentNode instanceof \DOMElement
               &&
               $node->parentNode->nodeName === 'html';
    }

    /**
     * @param \DOMNode $node
     *
     * @return bool
     */
    private function hasPreservedInterTagWhitespaceAfter(\DOMNode $node): bool
    {
        $nextNode = $node->nextSibling;

        return !$this->doRemoveWhitespaceAroundTags
               &&
               $this->isAsciiWhitespaceTextNode($nextNode)
               &&
               !$this->isIgnorableHtmlDirectChildWhitespace($nextNode);
    }

    /**
     * @param \DOMNode $node
     *
     * @return bool
     */
    private function hasPreservedInterTagWhitespaceBefore(\DOMNode $node): bool
    {
        $previousNode = $node->previousSibling;

        return !$this->doRemoveWhitespaceAroundTags
               &&
               $this->isAsciiWhitespaceTextNode($previousNode)
               &&
               !$this->isIgnorableHtmlDirectChildWhitespace($previousNode);
    }

    /**
     * @param \DOMNode|null $node
     *
     * @return bool
     */
    private function isCommentLikeNode(?\DOMNode $node): bool
    {
        if ($node instanceof \DOMComment) {
            return true;
        }

        if (
            !($node instanceof \DOMElement)
            ||
            $node->tagName !== $this->protectedChildNodesHelper
        ) {
            return false;
        }

        $id = $node->getAttribute('data-' . $this->protectedChildNodesHelper);
        if ($id === '' || !isset($this->protectedChildNodes[$id])) {
            return false;
        }

        return \strpos($this->protectedChildNodes[$id], '<!--') === 0;
    }

    /**
     * @param \DOMText $node
     *
     * @return bool
     */
    private function startsWithAsciiWhitespace(\DOMText $node): bool
    {
        return (bool) \preg_match('/^[\t\n\f\r ]/', $node->textContent);
    }

    /**
     * @param \DOMNode $node
     *
     * @return string
     */
    private function getDoctype(\DOMNode $node): string
    {
        // check the doc-type only if it wasn't generated by DomDocument itself
        if (!$this->withDocType) {
            return '';
        }

        foreach ($node->childNodes as $child) {
            if (
                $child instanceof \DOMDocumentType
                &&
                $child->name
            ) {
                if (!$child->publicId && $child->systemId) {
                    $tmpTypeSystem = 'SYSTEM';
                    $tmpTypePublic = '';
                } else {
                    $tmpTypeSystem = '';
                    $tmpTypePublic = 'PUBLIC';
                }

                return '<!DOCTYPE ' . $child->name
                       . ($child->publicId ? ' ' . $tmpTypePublic . ' "' . $child->publicId . '"' : '')
                       . ($child->systemId ? ' ' . $tmpTypeSystem . ' "' . $child->systemId . '"' : '')
                       . '>';
            }
        }

        return '';
    }

    private function minifyJsonString(string $json): string
    {
        $json = \trim($json);

        return (string) \preg_replace(
            '#(?s)("(?:[^"\\\\]|\\\\.)*"|[^" \n\r\t]+)|[ \n\r\t]+#u',
            '$1',
            $json
        );
    }

    /**
     * @return string[]
     */
    public function getDomainsToRemoveHttpPrefixFromAttributes(): array
    {
        return $this->domainsToRemoveHttpPrefixFromAttributes;
    }

    /**
     * @return bool
     */
    public function isDoOptimizeAttributes(): bool
    {
        return $this->doOptimizeAttributes;
    }

    /**
     * @return bool
     */
    public function isDoOptimizeViaHtmlDomParser(): bool
    {
        return $this->doOptimizeViaHtmlDomParser;
    }

    /**
     * @return bool
     */
    public function isDoRemoveComments(): bool
    {
        return $this->doRemoveComments;
    }

    /**
     * @return bool
     */
    public function isDoRemoveCommentsOnly(): bool
    {
        return $this->doRemoveCommentsOnly;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDefaultAttributes(): bool
    {
        return $this->doRemoveDefaultAttributes;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDeprecatedAnchorName(): bool
    {
        return $this->doRemoveDeprecatedAnchorName;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDeprecatedScriptCharsetAttribute(): bool
    {
        return $this->doRemoveDeprecatedScriptCharsetAttribute;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDeprecatedTypeFromScriptTag(): bool
    {
        return $this->doRemoveDeprecatedTypeFromScriptTag;
    }

    /**
     * @return bool
     */
    public function isDoMinifyJavaScript(): bool
    {
        return $this->doMinifyJavaScript;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDeprecatedTypeFromStylesheetLink(): bool
    {
        return $this->doRemoveDeprecatedTypeFromStylesheetLink;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDeprecatedTypeFromStyleAndLinkTag(): bool
    {
        return $this->doRemoveDeprecatedTypeFromStyleAndLinkTag;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDefaultMediaTypeFromStyleAndLinkTag(): bool
    {
        return $this->doRemoveDefaultMediaTypeFromStyleAndLinkTag;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDefaultTypeFromButton(): bool
    {
        return $this->doRemoveDefaultTypeFromButton;
    }

    /**
     * @return bool
     */
    public function isDoRemoveEmptyAttributes(): bool
    {
        return $this->doRemoveEmptyAttributes;
    }

    /**
     * @return bool
     */
    public function isDoRemoveDataAttributes(): bool
    {
        return $this->doRemoveDataAttributes;
    }

    /**
     * @return bool
     */
    public function isDoRemoveHttpPrefixFromAttributes(): bool
    {
        return $this->doRemoveHttpPrefixFromAttributes;
    }

    /**
     * @return bool
     */
    public function isDoRemoveHttpsPrefixFromAttributes(): bool
    {
        return $this->doRemoveHttpsPrefixFromAttributes;
    }

    /**
     * @return bool
     */
    public function isdoKeepHttpAndHttpsPrefixOnExternalAttributes(): bool
    {
        return $this->doKeepHttpAndHttpsPrefixOnExternalAttributes;
    }

    /**
     * @return bool
     */
    public function isDoMakeSameDomainsLinksRelative(): bool
    {
        return $this->doMakeSameDomainsLinksRelative;
    }

    /**
     * @return bool
     */
    public function isDoRemoveOmittedHtmlTags(): bool
    {
        return $this->doRemoveOmittedHtmlTags;
    }

    /**
     * @return bool
     */
    public function isDoRemoveOmittedQuotes(): bool
    {
        return $this->doRemoveOmittedQuotes;
    }

    /**
     * @return bool
     */
    public function isDoRemoveSpacesBetweenTags(): bool
    {
        return $this->doRemoveSpacesBetweenTags;
    }

    /**
     * @return bool
     */
    public function isDoRemoveValueFromEmptyInput(): bool
    {
        return $this->doRemoveValueFromEmptyInput;
    }

    /**
     * @return bool
     */
    public function isDoRemoveWhitespaceAroundTags(): bool
    {
        return $this->doRemoveWhitespaceAroundTags;
    }

    /**
     * @return bool
     */
    public function isDoSortCssClassNames(): bool
    {
        return $this->doSortCssClassNames;
    }

    /**
     * @return bool
     */
    public function isDoSortHtmlAttributes(): bool
    {
        return $this->doSortHtmlAttributes;
    }

    /**
     * @return bool
     */
    public function isDoSumUpWhitespace(): bool
    {
        return $this->doSumUpWhitespace;
    }

    /**
     * @return bool
     */
    public function isHTML4(): bool
    {
        return $this->isHTML4;
    }

    /**
     * @return bool
     */
    public function isXHTML(): bool
    {
        return $this->isXHTML;
    }

    /**
     * @param string $html
     * @param bool   $multiDecodeNewHtmlEntity
     *
     * @return string
     */
    public function minify($html, $multiDecodeNewHtmlEntity = false): string
    {
        $html = (string) $html;
        if (!isset($html[0])) {
            return '';
        }

        if ($this->doRemoveCommentsOnly) {
            return $this->removeCommentsOnlyFromHtmlString($html);
        }

        $html = \trim($html);
        if (!$html) {
            return '';
        }

        // reset
        $this->protectedChildNodes = [];

        // save old content
        $origHtml = $html;
        $origHtmlLength = \strlen($html);

        // -------------------------------------------------------------------------
        // Minify the HTML via "HtmlDomParser"
        // -------------------------------------------------------------------------

        if ($this->doOptimizeViaHtmlDomParser) {
            $html = $this->minifyHtmlDom($html, $multiDecodeNewHtmlEntity);
        }

        // -------------------------------------------------------------------------
        // Trim whitespace from html-string. [protected html is still protected]
        // -------------------------------------------------------------------------

        if (\strpos($html, ' ') !== false) {
            $html = $this->replaceOutsideOfRawText($html, [$this, 'removeSpacesInAndBetweenTags']);
        }

        // -------------------------------------------------------------------------
        // Restore protected HTML-code.
        // -------------------------------------------------------------------------

        while (\strpos($html, $this->protectedChildNodesHelper) !== false) {
            $html = (string) \preg_replace_callback(
                '/<(?<element>' . $this->protectedChildNodesHelper . ')(?<attributes> [^>]*)?>(?<value>.*?)<\/' . $this->protectedChildNodesHelper . '>/',
                [$this, 'restoreProtectedHtml'],
                $html
            );
        }

        // -------------------------------------------------------------------------
        // Restore protected HTML-entities.
        // -------------------------------------------------------------------------

        if ($this->doOptimizeViaHtmlDomParser) {
            $html = HtmlDomParser::putReplacedBackToPreserveHtmlEntities($html);
        }

        // ------------------------------------
        // Final clean-up
        // ------------------------------------

        // remove line breaks after the doctype and around "<html>" and "<head>"
        $html = $this->replaceOutsideOfRawText(
            $html,
            static function (string $htmlPart): string {
                return \preg_replace('#(<(?:/?(?:html|head)/?|!(?i:doctype) html)>)\n|\n(?=</?(?:html|head))#', '$1', $htmlPart) ?? $htmlPart;
            }
        );

        // self-closing tags, don't need a trailing slash ...
        $html = $this->replaceOutsideOfRawText($html, [$this, 'removeSlashFromVoidTags'], ['textarea']);

        // ------------------------------------
        // check if compression worked
        // ------------------------------------

        if ($origHtmlLength < \strlen($html)) {
            $html = $origHtml;
        }

        return $html;
    }

    /**
     * Change the html, but not the content of elements in which "<...>" is text and not a tag.
     *
     * @param string   $html
     * @param callable $callback
     * @param string[] $rawTextTags
     *
     * @phpstan-param callable(string): string $callback
     *
     * @return string
     */
    private function replaceOutsideOfRawText(
        string $html,
        callable $callback,
        array $rawTextTags = ['script', 'style', 'textarea']
    ): string {
        $openingTag = '#<(' . \implode('|', $rawTextTags) . ')(?=[\s/>])(?:=\s*+(?:"[^"]*+"|\'[^\']*+\')|[^>=]++|=)*+(?:>|\z)#i';

        $result = '';
        $position = 0;
        while (\preg_match($openingTag, $html, $matches, \PREG_OFFSET_CAPTURE, $position) === 1) {
            $rawTextStart = $matches[0][1] + \strlen($matches[0][0]);

            // without a closing tag, everything up to the end is text
            $closingTag = '#</' . $matches[1][0] . '(?=[\s/>])#i';
            $rawTextEnd = \preg_match($closingTag, $html, $matchesEnd, \PREG_OFFSET_CAPTURE, $rawTextStart) === 1
                ? $matchesEnd[0][1]
                : \strlen($html);

            $result .= $callback((string) \substr($html, $position, $rawTextStart - $position))
                       . \substr($html, $rawTextStart, $rawTextEnd - $rawTextStart);
            $position = $rawTextEnd;
        }

        return $result . $callback((string) \substr($html, $position));
    }

    /**
     * Remove extra whitespace between the attributes and (optional) between the tags, quoted values are kept.
     *
     * @param string $html
     *
     * @return string
     */
    private function removeSpacesInAndBetweenTags(string $html): string
    {
        $space = '[ \t\r\n\f]*+';
        $value = '"[^"]*+"|\'[^\']*+\'|[^ \t\r\n\f<>"\'][^ \t\r\n\f<>]*+|(?=[/>]|\z)';
        $attribute = '[^ \t\r\n\f=<>/]++(?:' . $space . '=' . $space . '(?:' . $value . '))?+';

        return \preg_replace_callback(
            '#(?:<([^/\s<>!]++)((?:' . $space . $attribute . ')*+)' . $space . '(/?)>|</[^<>]*+>|<![^<>]*+>|-->)(\s(?=<))?#',
            function (array $matches) use ($space, $attribute): string {
                $tag = $matches[0];
                $spaceAfterTag = $matches[4] ?? '';
                if ($spaceAfterTag !== '') {
                    $tag = \substr($tag, 0, -1);
                }

                if (isset($matches[1], $matches[2], $matches[3]) && $matches[1] !== '') {
                    $attributes = \preg_replace('#' . $space . '(' . $attribute . ')#', ' $1', $matches[2]) ?? $matches[2];
                    // "<a href=x />" is not "<a href=x/>"
                    $slash = $matches[3] !== '' && \preg_match('#=' . $space . '[^\s"\']++$#', $attributes) === 1 ? ' /' : $matches[3];
                    $tag = '<' . $matches[1] . $attributes . $slash . '>';
                }

                return $tag . ($this->doRemoveSpacesBetweenTags ? '' : $spaceAfterTag);
            },
            $html
        ) ?? $html;
    }

    /**
     * Remove the slash and the end tag of void elements.
     *
     * @param string $html
     *
     * @return string
     */
    private function removeSlashFromVoidTags(string $html): string
    {
        $replace = [];
        $replacement = [];
        foreach (self::$selfClosingTags as $selfClosingTag) {
            $replace[] = '<' . $selfClosingTag . '/>';
            $replacement[] = '<' . $selfClosingTag . '>';
            $replace[] = '<' . $selfClosingTag . ' />';
            $replacement[] = '<' . $selfClosingTag . '>';
            $replace[] = '></' . $selfClosingTag . '>';
            $replacement[] = '>';
        }

        return \str_replace($replace, $replacement, $html);
    }

    /**
     * @param \DOMNode $node
     *
     * @return \DOMNode|null
     */
    protected function getNextSiblingOfTypeDOMElement(\DOMNode $node)
    {
        while (true) {
            /** @var \DOMElement|\DOMText|null $nodeTmp - false-positive error from phpstan */
            $nodeTmp = $node->nextSibling;

            if ($nodeTmp === null) {
                return null;
            }

            if (
                $nodeTmp instanceof \DOMElement
                &&
                $nodeTmp->tagName === $this->protectedChildNodesHelper
            ) {
                if ($this->isCommentLikeNode($nodeTmp)) {
                    return $nodeTmp;
                }

                $node = $nodeTmp;

                continue;
            }

            if ($nodeTmp instanceof \DOMText) {
                if (
                    \trim($nodeTmp->textContent) !== ''
                    &&
                    \strpos($nodeTmp->textContent, '<') === false
                ) {
                    return $nodeTmp;
                }

                $node = $nodeTmp;

                continue;
            }

            return $nodeTmp;
        }
    }

    /**
     * Check if the current string is an conditional comment.
     *
     * INFO: since IE >= 10 conditional comment are not working anymore
     *
     * <!--[if expression]> HTML <![endif]-->
     * <![if expression]> HTML <![endif]>
     *
     * @param string $comment
     *
     * @return bool
     */
    private function isConditionalComment($comment): bool
    {
        if (\strpos($comment, '[if ') !== false) {
            /** @noinspection RegExpRedundantEscape */
            /** @noinspection NestedPositiveIfStatementsInspection */
            if (\preg_match('/^\[if [^\]]+\]/', $comment)) {
                return true;
            }
        }

        if (\strpos($comment, '[endif]') !== false) {
            /** @noinspection RegExpRedundantEscape */
            /** @noinspection NestedPositiveIfStatementsInspection */
            if (\preg_match('/\[endif\]$/', $comment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if the current string is an special comment.
     *
     * @param string $comment
     *
     * @return bool
     */
    private function isSpecialComment($comment): bool
    {
        foreach ($this->specialHtmlCommentsStaringWith as $search) {
            if (\strpos($comment, $search) === 0) {
                return true;
            }
        }

        foreach ($this->specialHtmlCommentsEndingWith as $search) {
            if (\substr($comment, -\strlen($search)) === $search) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $html
     * @param bool   $multiDecodeNewHtmlEntity
     *
     * @return string
     */
    private function minifyHtmlDom($html, $multiDecodeNewHtmlEntity): string
    {
        // init dom
        $dom = new HtmlDomParser();
        $dom->useKeepBrokenHtml($this->keepBrokenHtml);

        if ($this->templateLogicSyntaxInSpecialScriptTags !== null) {
            $dom->overwriteTemplateLogicSyntaxInSpecialScriptTags($this->templateLogicSyntaxInSpecialScriptTags);
        }
      
        if ($this->specialScriptTags !== null) {
            $dom->overwriteSpecialScriptTags($this->specialScriptTags);
        }

        $dom->getDocument()->preserveWhiteSpace = false; // remove redundant white space
        $dom->getDocument()->formatOutput = false; // do not formats output with indentation

        // Remove content before <!DOCTYPE.*> because otherwise the DOMDocument can not handle the input.
        if (\stripos($html, '<!DOCTYPE') !== false) {
            // In comments, attribute values and the text of e.g. a script it is not a doctype.
            $attributes = '(?:=\s*+(?:"[^"]*+"|\'[^\']*+\')|[^>])*+';
            $notMarkup = '<!--.*?(?:-->|\z)'
                         . '|<(script|style|textarea|title)(?=[\s/>])' . $attributes . '(?:>|\z).*?(?:</\1(?=[\s/>])|\z)'
                         . '|<[a-z/]' . $attributes . '(?:>|\z)';
            if (\preg_match('#<!DOCTYPE(?: [^>]*)?>|(?:' . $notMarkup . ')(*SKIP)(*FAIL)#si', $html, $matchesDoctype, \PREG_OFFSET_CAPTURE) === 1) {
                $html = (string) \substr($html, $matchesDoctype[0][1]);
            }
        }

        // -------------------------------------------------------------------------
        // Protect xml:lang attributes from being stripped or mangled by the libxml
        // HTML parser on PHP < 8.0.  Namespace-prefixed attributes like xml:lang are
        // silently discarded when libxml loads HTML in older versions, resulting in
        // duplicate plain `lang` attributes in the output.
        //
        // Strategy: replace xml:lang="VAL" with a plain placeholder attribute name
        // and, when no lang="VAL" already exists on the same element, also inject
        // lang="VAL" so the output is the same on all PHP versions.
        //
        // Restoration below converts the lowercased placeholder back to xml:lang.
        // -------------------------------------------------------------------------

        $hasXmlLang = \stripos($html, 'xml:lang') !== false;
        if ($hasXmlLang) {
            $html = (string) \preg_replace_callback(
                '/<([a-zA-Z][^>]*)\s+xml:lang=(["\']?)([^"\'>\s]+)\2([^>]*)>/i',
                static function ($m) {
                    $attrsBefore = $m[1];
                    $quote       = $m[2];
                    $value       = $m[3];
                    $attrsAfter  = $m[4];
                    // Only inject lang=VAL when no lang attribute is already present.
                    $hasLang = (bool) \preg_match('/\blang=/i', $attrsBefore . $attrsAfter);
                    $out = '<' . $attrsBefore . ' HTMLMINXMLLANG=' . $quote . $value . $quote . $attrsAfter;
                    if (!$hasLang) {
                        $out .= ' lang=' . $quote . $value . $quote;
                    }
                    return $out . '>';
                },
                $html
            );
        }

        // load dom
        $dom->loadHtml($html);

        $this->withDocType = (\stripos($html, '<!DOCTYPE') === 0);

        $doctypeStr = $this->getDoctype($dom->getDocument());

        if ($doctypeStr) {
            $this->isHTML4 = \strpos($doctypeStr, 'html4') !== false;
            $this->isXHTML = \strpos($doctypeStr, 'xhtml1') !== false;
        }

        // -------------------------------------------------------------------------
        // Protect <nocompress> HTML tags first.
        // -------------------------------------------------------------------------

        $dom = $this->protectTagHelper($dom, 'nocompress');

        // -------------------------------------------------------------------------
        // Notify the Observer before the minification.
        // -------------------------------------------------------------------------

        foreach ($dom->findMulti('*') as $element) {
            $this->notifyObserversAboutDomElementBeforeMinification($element);
        }

        // -------------------------------------------------------------------------
        // Protect HTML tags and conditional comments.
        // -------------------------------------------------------------------------

        $dom = $this->protectTags($dom);

        // -------------------------------------------------------------------------
        // Remove default HTML comments. [protected html is still protected]
        // -------------------------------------------------------------------------

        if ($this->doRemoveComments) {
            $dom = $this->removeComments($dom);
        }

        // -------------------------------------------------------------------------
        // Sum-Up extra whitespace from the Dom. [protected html is still protected]
        // -------------------------------------------------------------------------

        if ($this->doSumUpWhitespace) {
            $dom = $this->sumUpWhitespace($dom);
        }

        foreach ($dom->findMulti('*') as $element) {
            // -------------------------------------------------------------------------
            // Remove whitespace around tags. [protected html is still protected]
            // -------------------------------------------------------------------------

            if ($this->doRemoveWhitespaceAroundTags) {
                $this->removeWhitespaceAroundTags($element);
            }

            // -------------------------------------------------------------------------
            // Notify the Observer after the minification.
            // -------------------------------------------------------------------------

            $this->notifyObserversAboutDomElementAfterMinification($element);
        }

        // -------------------------------------------------------------------------
        // Convert the Dom into a string.
        // -------------------------------------------------------------------------

        $result = $dom->fixHtmlOutput(
            $doctypeStr . $this->domNodeToString($dom->getDocument()),
            $multiDecodeNewHtmlEntity
        );

        // Restore xml:lang from its placeholder. libxml lowercases attribute names,
        // so the stored placeholder comes back as htmlminxmllang in the DOM output.
        if ($hasXmlLang) {
            $result = \str_ireplace(' htmlminxmllang=', ' xml:lang=', $result);
        }

        return $result;
    }

    /**
     * @param SimpleHtmlDomInterface $domElement
     *
     * @return void
     */
    private function notifyObserversAboutDomElementAfterMinification(SimpleHtmlDomInterface $domElement)
    {
        foreach ($this->domLoopObservers as $observer) {
            $observer->domElementAfterMinification($domElement, $this);
        }
    }

    /**
     * @param SimpleHtmlDomInterface $domElement
     *
     * @return void
     */
    private function notifyObserversAboutDomElementBeforeMinification(SimpleHtmlDomInterface $domElement)
    {
        foreach ($this->domLoopObservers as $observer) {
            $observer->domElementBeforeMinification($domElement, $this);
        }
    }

    /**
     * @param HtmlDomParser $dom
     * @param string        $selector
     *
     * @return HtmlDomParser
     */
    private function protectTagHelper(HtmlDomParser $dom, string $selector): HtmlDomParser
    {
        foreach ($dom->findMulti($selector) as $element) {
            if ($element->isRemoved()) {
                continue;
            }

            $parentNode = $element->parentNode();
            if ($parentNode !== null && $parentNode->getNode()->nodeValue !== null) {
                $this->protectedChildNodes[$this->protected_tags_counter] = $parentNode->innerHtml();
                $parentNode->getNode()->nodeValue = '<' . $this->protectedChildNodesHelper . ' data-' . $this->protectedChildNodesHelper . '="' . $this->protected_tags_counter . '"></' . $this->protectedChildNodesHelper . '>';
            }

            ++$this->protected_tags_counter;
        }

        return $dom;
    }

    /**
     * Prevent changes of inline "styles" and "scripts".
     *
     * @param HtmlDomParser $dom
     *
     * @return HtmlDomParser
     */
    private function protectTags(HtmlDomParser $dom): HtmlDomParser
    {
        $this->protectTagHelper($dom, 'code');

        foreach ($dom->findMulti('script, style') as $element) {
            if ($element->isRemoved()) {
                continue;
            }

            if ($element->tag === 'script' || $element->tag === 'style') {
                $attributes = $element->getAllAttributes();
                // skip external links
                if (isset($attributes['src'])) {
                    continue;
                }
            }

            $innerHtml = $element->innerHtml();

            // On PHP < 8.0 the simplevokubroken-hash mechanism restores content
            // (including surrounding newlines/spaces) AFTER fixHtmlOutput's trim
            // has already run, so regular scripts would carry extra whitespace.
            // On PHP >= 8.0 innerhtml already returns trimmed content for regular
            // scripts, so this trim is a no-op there.
            //
            // Template-type scripts (text/x-custom-template, etc.) are hashed via
            // the EJS/ERB path on ALL PHP versions, and their tests intentionally
            // expect leading/trailing whitespace to be preserved – so skip trim for
            // those types.
            $activeSpecialTypes = $this->specialScriptTags ?? [
                'text/html',
                'text/template',
                'text/x-custom-template',
                'text/x-handlebars-template',
            ];
            $scriptType = isset($attributes) ? \strtolower(\trim((string) ($attributes['type'] ?? ''))) : '';
            $isJsonLdScript = $element->tag === 'script' && \strpos($scriptType, 'application/ld+json') === 0;
            if ($isJsonLdScript) {
                $innerHtml = $this->minifyJsonString($innerHtml);
            } elseif ($element->tag !== 'script' || !\in_array($scriptType, $activeSpecialTypes, true)) {
                $innerHtml = \trim($innerHtml);
            }

            if (
                $this->doMinifyJavaScript
                &&
                $element->tag === 'script'
                &&
                !\in_array($scriptType, $activeSpecialTypes, true)
                &&
                $this->isInlineJavaScriptType($scriptType)
            ) {
                $originalInnerHtml = $innerHtml;
                try {
                    $minifiedInnerHtml = \JShrink\Minifier::minify($innerHtml);
                    $innerHtml = \is_string($minifiedInnerHtml) ? $minifiedInnerHtml : $originalInnerHtml;
                } catch (\Exception $e) {
                    $innerHtml = $originalInnerHtml;
                }
            }

            $this->protectedChildNodes[$this->protected_tags_counter] = $innerHtml;
            $element->getNode()->nodeValue = '<' . $this->protectedChildNodesHelper . ' data-' . $this->protectedChildNodesHelper . '="' . $this->protected_tags_counter . '"></' . $this->protectedChildNodesHelper . '>';

            ++$this->protected_tags_counter;
        }

        foreach ($dom->findMulti('//comment()') as $element) {
            if ($element->isRemoved()) {
                continue;
            }

            $text = $element->text();

            if (
                !$this->isConditionalComment($text)
                &&
                !$this->isSpecialComment($text)
            ) {
                continue;
            }

            $this->protectedChildNodes[$this->protected_tags_counter] = '<!--' . \trim($text) . '-->';

            /* @var $node \DOMComment */
            $node = $element->getNode();
            $doc = $node->ownerDocument;
            if ($doc !== null) {
                $child = $doc->createElement($this->protectedChildNodesHelper);
                $child->setAttribute('data-' . $this->protectedChildNodesHelper, (string) $this->protected_tags_counter);
                $parentNode = $node->parentNode;
                if ($parentNode !== null) {
                    $parentNode->replaceChild($child, $node);
                }
            }

            ++$this->protected_tags_counter;
        }

        return $dom;
    }

    /**
     * @param string $scriptType
     *
     * @return bool
     */
    private function isInlineJavaScriptType(string $scriptType): bool
    {
        if ($scriptType === '' || $scriptType === 'module') {
            return true;
        }

        return \stripos($scriptType, 'javascript') !== false || \stripos($scriptType, 'ecmascript') !== false;
    }

    /**
     * Remove comments in the dom.
     *
     * @param HtmlDomParser $dom
     *
     * @return HtmlDomParser
     */
    private function removeComments(HtmlDomParser $dom): HtmlDomParser
    {
        foreach ($dom->findMulti('//comment()') as $commentWrapper) {
            $comment = $commentWrapper->getNode();
            $val = $comment->nodeValue;
            if ($val === null) {
                continue;
            }
            if (\strpos($val, '[') === false) {
                $parentNode = $comment->parentNode;
                if ($parentNode !== null) {
                    $parentNode->removeChild($comment);
                }
            }
        }

        $dom->getDocument()->normalizeDocument();

        return $dom;
    }

    /**
     * Remove comments from html-string using the DOM and keep all other content untouched.
     *
     * @param string $html
     *
     * @return string
     */
    private function removeCommentsOnlyFromHtmlString(string $html): string
    {
        $dom = new HtmlDomParser();
        $dom->useKeepBrokenHtml($this->keepBrokenHtml);

        if ($this->templateLogicSyntaxInSpecialScriptTags !== null) {
            $dom->overwriteTemplateLogicSyntaxInSpecialScriptTags($this->templateLogicSyntaxInSpecialScriptTags);
        }

        if ($this->specialScriptTags !== null) {
            $dom->overwriteSpecialScriptTags($this->specialScriptTags);
        }

        $dom->loadHtml($html);

        foreach ($dom->findMulti('//comment()') as $commentWrapper) {
            $comment = $commentWrapper->getNode();
            $commentValue = $comment->nodeValue;
            if ($commentValue === null) {
                continue;
            }
            if (
                $this->isConditionalComment($commentValue)
                ||
                $this->isSpecialComment($commentValue)
            ) {
                continue;
            }

            $parentNode = $comment->parentNode;
            if ($parentNode !== null) {
                $parentNode->removeChild($comment);
            }
        }

        $dom->getDocument()->normalizeDocument();

        return $dom->fixHtmlOutput($dom->html());
    }

    /**
     * Trim tags in the dom.
     *
     * @param SimpleHtmlDomInterface $element
     *
     * @return void
     */
    private function removeWhitespaceAroundTags(SimpleHtmlDomInterface $element)
    {
        if (isset(self::$trimWhitespaceFromTags[$element->tag])) {
            $node = $element->getNode();

            /** @var \DOMNode[] $candidates */
            $candidates = [];
            if ($node->childNodes->length > 0) {
                $candidates[] = $node->firstChild;
                $candidates[] = $node->lastChild;
                $candidates[] = $node->previousSibling;
                $candidates[] = $node->nextSibling;
            }

            /** @var mixed $candidate - false-positive error from phpstan */
            foreach ($candidates as &$candidate) {
                if ($candidate === null) {
                    continue;
                }

                if ($candidate->nodeType === \XML_TEXT_NODE) {
                    $nodeValueTmp = \preg_replace(self::$regExSpace, ' ', $candidate->nodeValue);
                    if ($nodeValueTmp !== null) {
                        $candidate->nodeValue = $nodeValueTmp;
                    }
                }
            }
        }
    }

    /**
     * Callback function for preg_replace_callback use.
     *
     * @param array<string, string> $matches PREG matches
     *
     * @return string
     */
    private function restoreProtectedHtml($matches): string
    {
        \preg_match('/=["\']*(?<id>\d+)/', $matches['attributes'], $matchesInner);

        return isset($matchesInner['id']) ? ($this->protectedChildNodes[(int) $matchesInner['id']] ?? '') : '';
    }

    /**
     * @param string[] $domainsToRemoveHttpPrefixFromAttributes
     *
     * @return $this
     */
    public function setDomainsToRemoveHttpPrefixFromAttributes($domainsToRemoveHttpPrefixFromAttributes): self
    {
        $this->domainsToRemoveHttpPrefixFromAttributes = $domainsToRemoveHttpPrefixFromAttributes;

        return $this;
    }

    /**
     * @param string[] $startingWith
     * @param string[] $endingWith
     *
     * @return $this
     */
    public function setSpecialHtmlComments(array $startingWith, array $endingWith = []): self
    {
        $this->specialHtmlCommentsStaringWith = $startingWith;
        $this->specialHtmlCommentsEndingWith = $endingWith;

        return $this;
    }

    /**
     * Sum-up extra whitespace from dom-nodes.
     *
     * @param HtmlDomParser $dom
     *
     * @return HtmlDomParser
     */
    private function sumUpWhitespace(HtmlDomParser $dom): HtmlDomParser
    {
        foreach ($dom->findMulti('//text()') as $text_node_wrapper) {
            /* @var $text_node \DOMNode */
            $text_node = $text_node_wrapper->getNode();
            $xp = $text_node->getNodePath();
            if ($xp === null) {
                continue;
            }

            $doSkip = false;
            foreach (self::$skipTagsForRemoveWhitespace as $pattern) {
                if (\strpos($xp, '/' . $pattern) !== false) {
                    $doSkip = true;

                    break;
                }
            }
            if ($doSkip) {
                continue;
            }

            if ($text_node->nodeValue === null) {
                continue;
            }

            $nodeValueTmp = \preg_replace(self::$regExSpace, ' ', $text_node->nodeValue);
            if ($nodeValueTmp !== null) {
                $text_node->nodeValue = $nodeValueTmp;
            }
        }

        $dom->getDocument()->normalizeDocument();

        return $dom;
    }

    /**
     * WARNING: maybe bad for performance ...
     *
     * @param bool $keepBrokenHtml
     *
     * @return HtmlMin
     */
    public function useKeepBrokenHtml(bool $keepBrokenHtml): self
    {
        $this->keepBrokenHtml = $keepBrokenHtml;

        return $this;
    }

    /**
     * @param array<int, mixed> $templateLogicSyntaxInSpecialScriptTags
     *
     * @return HtmlMin
     */
    public function overwriteTemplateLogicSyntaxInSpecialScriptTags(array $templateLogicSyntaxInSpecialScriptTags): self
    {
        $validatedTemplateLogicSyntaxInSpecialScriptTags = [];
        foreach ($templateLogicSyntaxInSpecialScriptTags as $tmp) {
            if (!\is_string($tmp)) {
                throw new \InvalidArgumentException('overwriteTemplateLogicSyntaxInSpecialScriptTags only allows string[]');
            }

            $validatedTemplateLogicSyntaxInSpecialScriptTags[] = $tmp;
        }

        $this->templateLogicSyntaxInSpecialScriptTags = $validatedTemplateLogicSyntaxInSpecialScriptTags;

        return $this;
    }


    /**
     * @param array<int, mixed> $specialScriptTags
     *
     * @return HtmlMin
     */
    public function overwriteSpecialScriptTags(array $specialScriptTags): self
    {
        $validatedSpecialScriptTags = [];
        foreach ($specialScriptTags as $tag) {
            if (!\is_string($tag)) {
                throw new \InvalidArgumentException('overwriteSpecialScriptTags only allows string[]');
            }

            $validatedSpecialScriptTags[] = $tag;
        }

        $this->specialScriptTags = $validatedSpecialScriptTags;

        return $this;
    }
}
