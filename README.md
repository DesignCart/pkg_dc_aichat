<h1>Design Cart AI Chat for Joomla 6</h1>
<p>Design Cart AI Chat helps visitors find answers in the articles you publish on your Joomla website. A visitor can ask a question in their own words, get a short answer, and follow a link to the original source. When the available content does not answer the question, the assistant can direct the visitor to a contact page in their language.</p>
<p>I built this extension because a language model can explain what a product configurator is, but it cannot reliably tell a customer what <strong>my particular configurator</strong> supports. If I publish a new feature on Monday, I want visitors to be able to ask about it on Tuesday. With this package, I can publish the explanation in Joomla, refresh its index, and make it available to the chat.</p>
<p>I describe my own setup and compare the estimated API costs for 100, 1,000, and 10,000 questions in the <a href="https://www.designcart.pl/laboratorium/397-czat-ai-bez-abonamentow-operujacy-tylko-na-tresciach-ze-strony-pakiet-dla-joomla.html">Design Cart AI Chat for Joomla project guide</a>.</p>
<p><strong>Package version:</strong> 1.5.4 · <strong>Platform:</strong> Joomla 6 · <strong>License:</strong> GPL-2.0-or-later</p>
<h2>How it works 🔎</h2>
<p>Design Cart AI Chat uses <strong>retrieval-augmented generation (RAG)</strong>. You choose the articles that make up the knowledge base. The extension searches those articles by meaning and gives the chat model the material it needs to compose a reply.</p>
<ol start="1">
<li><strong>Index an article.</strong> The extension combines its title, category name, metadata, introductory text, and full text into a plain-text document. An embedding model converts that document into a vector, which the extension stores in the Joomla database.</li>
<li><strong>Receive a question.</strong> A visitor asks something like “Can I design a fence for sloping ground?” The extension uses the same embedding model to represent the question.</li>
<li><strong>Find relevant sources.</strong> The extension ranks candidates by cosine similarity, applies the configured relevance threshold, and selects up to three sources. For Joomla articles, it checks publication, access, and whether the indexed content still matches the current document.</li>
<li><strong>Generate an answer.</strong> The chat provider receives the question, excerpts from the selected sources, and optional conversation history. The reply can include links so the visitor can read the original material.</li>
</ol>
<p>A short greeting such as “Hello” can be handled locally. If no source meets the relevance threshold, the extension can display the configured fallback without calling the chat model.</p>
<h3>What gets indexed?</h3>
<p>Version 1.5.4 builds <strong>one vector per article</strong>. Once an article is selected, the chat model receives the beginning of its prepared document, subject to the configured character limit. This matters for long guides. If a price or compatibility requirement appears only near the end, the extension may find the right article while the model still lacks the detail needed to answer.</p>
<p>For example, if customers regularly ask which Joomla versions an extension supports, I put that information near the beginning of the article. It makes the answer easier to find for both visitors and the assistant.</p>
<p>The package also includes optional support for <strong>Design Cart Magic offer pages</strong>. Links to external websites or PDF files inside an article do not automatically add those documents to the index.</p>
<h2>What is included? 📦</h2>
<p>Install the complete <code dir="ltr">pkg_dc_aichat.zip</code> archive through the Joomla extension installer.</p>
<div>
<div>
<div>
<table>
<thead>
<tr>
<th>Extension</th>
<th>Purpose</th>
</tr>
</thead>
<tbody>
<tr>
<td><code dir="ltr">com_dcaichat</code></td>
<td>Provides the administrator dashboard, content indexing, AI settings, and the public endpoint that receives questions.</td>
</tr>
<tr>
<td><code dir="ltr">mod_dcaichat</code></td>
<td>Displays an inline chat in a Joomla module position. Use menu assignments to choose where it appears.</td>
</tr>
<tr>
<td><code dir="ltr">plg_system_dcaichat</code></td>
<td>Adds a floating chat button and popup. It also handles article save and delete events to keep vectors up to date.</td>
</tr>
<tr>
<td><code dir="ltr">lib_dcaichat</code></td>
<td>Provides the shared API clients, indexing, semantic search, answer generation, caching, and conversation handling.</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
<h2>Quick start 🚀</h2>
<ol start="1">
<li>Install <code dir="ltr">pkg_dc_aichat.zip</code> in Joomla.</li>
<li>Open <strong>Components → Design Cart AI Chat → Settings</strong>.</li>
<li>Configure the <strong>chat API</strong> and test the connection.</li>
<li>Configure the <strong>embedding API</strong>, test it separately, and save the settings.</li>
<li>Open the component’s <strong>content indexing</strong> screen. Select a published article whose contents you know well and generate its vector.</li>
<li>Publish the <strong>inline module</strong> in a visible template position or enable the <strong>system plugin</strong> and its popup.</li>
<li>Ask a question answered near the beginning of your test article. Open the source link and check the reply against the original text.</li>
</ol>
<p>For a second test, ask about a detail you have never published. This lets you check the fallback message and contact link before opening the assistant to visitors.</p>
<h2>Using OpenAI embeddings with DeepSeek replies</h2>
<p>I use <strong>OpenAI for embeddings</strong> and <strong>DeepSeek for replies</strong>. OpenAI creates the vectors for articles and questions. DeepSeek receives the selected excerpts and writes the answer. The DeepSeek integration in this package supports chat, while embeddings are configured separately.</p>
<div>
<div>
<div>
<table>
<thead>
<tr>
<th>Setting</th>
<th>My configuration</th>
</tr>
</thead>
<tbody>
<tr>
<td>Chat provider</td>
<td>DeepSeek</td>
</tr>
<tr>
<td>Chat endpoint</td>
<td><code dir="ltr">https://api.deepseek.com/chat/completions</code></td>
</tr>
<tr>
<td>Chat model</td>
<td>A currently available DeepSeek chat model for your API account</td>
</tr>
<tr>
<td>Chat API key</td>
<td>DeepSeek API key</td>
</tr>
<tr>
<td>Use the same provider and key for embeddings</td>
<td>Off</td>
</tr>
<tr>
<td>Embedding provider</td>
<td>OpenAI</td>
</tr>
<tr>
<td>Embedding endpoint</td>
<td><code dir="ltr">https://api.openai.com/v1/embeddings</code></td>
</tr>
<tr>
<td>Embedding model</td>
<td><code dir="ltr">text-embedding-3-small</code></td>
</tr>
<tr>
<td>Embedding API key</td>
<td>OpenAI API key</td>
</tr>
<tr>
<td>Embedding prefix</td>
<td>Empty for this setup</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
<p>The model field is editable, so you can enter a current provider model ID if the suggestion bundled with the package is outdated.</p>
<p><strong>Changing the chat model</strong> lets you try another provider or compare writing quality while keeping your existing article vectors. <strong>Changing the embedding model</strong> requires re-indexing your sources so that article and question vectors remain comparable.</p>
<h3>Supported provider configurations</h3>
<div>
<div>
<div>
<table>
<thead>
<tr>
<th>Function</th>
<th>Providers available in the package</th>
</tr>
</thead>
<tbody>
<tr>
<td>Chat replies</td>
<td>OpenAI, Google Gemini, Anthropic, DeepSeek, Groq, OpenRouter, or a custom OpenAI-compatible endpoint</td>
</tr>
<tr>
<td>Embeddings</td>
<td>OpenAI, Google Gemini, or a custom compatible embeddings endpoint</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
<h2>Managing the knowledge base</h2>
<p>The content screen lists published articles with their category, language, and indexing status. Filter by category to work on one section of the website, index a single article, or select several items and process them in a queue.</p>
<div>
<div>
<div>
<table>
<thead>
<tr>
<th>Status</th>
<th>Meaning</th>
</tr>
</thead>
<tbody>
<tr>
<td>Missing</td>
<td>The source has no stored vector yet.</td>
</tr>
<tr>
<td>Ready</td>
<td>The dashboard has a vector for the configured model and shows no newer source modification.</td>
</tr>
<tr>
<td>Update required</td>
<td>The source has been modified since indexing or its vector was created with another model.</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
<p>The category filter helps manage the indexing queue. It does not create a separate knowledge base for each module instance.</p>
<p>To refresh vectors when published articles are saved, enable <strong>automatic vectorisation</strong> in the component and keep the system plugin enabled in Joomla. Each eligible save can trigger a paid embedding request. If you save drafts or revisions frequently, manual indexing lets you refresh the article once you have finished editing.</p>
<h2>Component settings ⚙️</h2>
<h3>General</h3>
<p>Enable the assistant, choose whether sources are visible, and configure automatic indexing. You can also edit the system prompt, the message shown when the answer is unknown, and the contact page used for each site language.</p>
<p>Conversation logging controls whether new questions and answers are stored on the server. With logging enabled, you can include up to <strong>20 previous question-and-answer pairs</strong> in subsequent requests. The default is six. With logging disabled, the extension omits message contents from new operational records, and server-side conversation context and response caching are unavailable.</p>
<p>The frontend separately keeps up to <strong>40 recent messages</strong> in the browser’s local storage when available. This allows the widget to restore the visible conversation. Visitors can start a new chat from the interface.</p>
<h3>Chat API</h3>
<p>Choose the provider, enter the model ID, check the endpoint, and provide the chat API key. Use the connection test to verify that the provider accepts the configuration. A successful test confirms connectivity. Asking a question about an indexed article also checks retrieval and answer generation.</p>
<h3>Embeddings</h3>
<p>Choose whether to reuse the chat provider and key or configure a separate service. For a separate service, enter its provider, model, embeddings endpoint, and API key. An optional prefix is available for models that require one. The connection test lets you verify this part of the setup independently.</p>
<h3>Search and limits</h3>
<div>
<div>
<div>
<table>
<thead>
<tr>
<th>Setting</th>
<th align="right">Default</th>
<th align="right">Available range</th>
</tr>
</thead>
<tbody>
<tr>
<td>Maximum number of retrieved sources</td>
<td align="right">3</td>
<td align="right">1–3</td>
</tr>
<tr>
<td>Minimum similarity score</td>
<td align="right">35%</td>
<td align="right">0–100%</td>
</tr>
<tr>
<td>Context per Joomla article</td>
<td align="right">1,500 characters</td>
<td align="right">200–8,000</td>
</tr>
<tr>
<td>Maximum answer length</td>
<td align="right">700 characters</td>
<td align="right">120–2,000</td>
</tr>
<tr>
<td>Source text used for embedding</td>
<td align="right">6,000 characters</td>
<td align="right">1,000–20,000</td>
</tr>
<tr>
<td>Chat model timeout</td>
<td align="right">45 seconds</td>
<td align="right">10–120</td>
</tr>
<tr>
<td>Response cache lifetime</td>
<td align="right">600 seconds</td>
<td align="right">0–86,400</td>
</tr>
<tr>
<td>Questions per session per minute</td>
<td align="right">5</td>
<td align="right">0–60</td>
</tr>
</tbody>
</table>
</div>
</div>
</div>
<p>The similarity score measures how closely a question matches a source. It is not a probability that the answer is correct. If the assistant misses an obvious answer, check the source text, indexing status, and excerpt length before lowering the threshold.</p>
<h2>Inline module or floating popup?</h2>
<p>Use the <strong>inline module</strong> when the chat belongs at a specific point on a page, such as directly below a case study. Assign it to a template position and the relevant menu items. You can configure the title, subtitle, welcome text, input placeholder, source visibility, and up to eight suggested questions. Each suggestion goes on its own line. Clicking one sends the question.</p>
<p>Use the <strong>system plugin</strong> when visitors should be able to open the assistant while browsing the site. Choose the bottom-left or bottom-right corner, set the button label, and customise the panel text. Both interfaces support separate colours for visitor messages and assistant replies, an accent colour, and adjustable corner rounding. The module also offers automatic contrast for its start screen, while the popup has separate colours for its floating button.</p>
<p><strong>Want inline chat with automatic indexing?</strong> Publish the module, keep the system plugin enabled, and turn off only the popup in the plugin settings. Article-save handling will continue to work when automatic vectorisation is enabled in the component.</p>
<h2>Understanding API costs</h2>
<p>The first indexing pass uses embedding tokens for the selected documents. A typical new question then incurs two costs: an embedding for retrieval and a chat request for the answer. The chat request includes the instructions, question, source excerpts, and any enabled conversation history.</p>
<p>A ready response served from the extension’s cache can skip both API calls. When a new question produces no qualifying source, the embedding request has already taken place, but the chat generation step is skipped. These differences are worth including when estimating costs from traffic.</p>
<p><a href="https://developers.openai.com/api/docs/pricing?utm_source=chatgpt.com">OpenAI API pricing</a> · <a href="https://api-docs.deepseek.com/quick_start/pricing/?utm_source=chatgpt.com">DeepSeek API pricing</a></p>
<h2>Author</h2>
<p>Developed by <a href="https://pawelnosko.pl/">Paweł Nosko</a> at <a href="https://www.designcart.pl/">Design Cart</a>.</p>
