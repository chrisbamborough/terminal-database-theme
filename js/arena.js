console.log("Arena.js script loaded!");

jQuery(document).ready(function ($) {
  console.log("jQuery ready fired!");

  // Test if containers exist
  console.log("Testing containers:");
  console.log("Arena content container:", $("#arena-content").length);
  console.log("Imgexhaust container:", $("#imgexhaust-feed").length);
  console.log("Arena ticker container:", $("#arena-ticker-text").length);

  // Main initialization function
  async function initializeArenaFeeds() {
    try {
      // First, load the main arena content if it exists (for arena page)
      const mainArenaContainer = $("#arena-content");
      if (mainArenaContainer.length) {
        const channelSlug = mainArenaContainer.data("channel");
        if (channelSlug) {
          console.log("Loading main arena feed:", channelSlug);
          await loadMainArenaFeed(channelSlug);
          console.log("Main arena feed loaded successfully");
        }
      }

      // Load the ticker feed (can be on any page)
      const tickerContainer = $("#arena-ticker-text");
      if (tickerContainer.length) {
        // Always use the ticker's own data-channel attribute
        const tickerChannelSlug =
          tickerContainer.data("channel") || "journal-1ba-xnkifpm";
        console.log("Loading ticker feed:", tickerChannelSlug);
        try {
          await loadTickerFeed(tickerChannelSlug);
          console.log("Ticker feed loaded successfully");
        } catch (tickerError) {
          console.error("Ticker feed failed:", tickerError);
        }
      }

      // Load the imgexhaust feed independently (for writing page)
      const imgexhaustContainer = $("#imgexhaust-feed");
      if (imgexhaustContainer.length) {
        const imgChannelSlug = imgexhaustContainer.data("channel");
        if (imgChannelSlug) {
          console.log("Loading imgexhaust feed:", imgChannelSlug);
          console.log("Imgexhaust container found:", imgexhaustContainer);
          try {
            await loadImgexhaustFeed(imgChannelSlug);
            console.log("Imgexhaust feed loaded successfully");
          } catch (imgexhaustError) {
            console.error("Imgexhaust feed failed:", imgexhaustError);
          }
        } else {
          console.log("No imgexhaust channel slug found");
        }
      } else {
        console.log("No imgexhaust container found");
      }

      // Load the featured arena card for the writing page's visual blog column
      const featuredArenaContainer = $("#featured-arena-feed");
      if (featuredArenaContainer.length) {
        const featuredChannelSlug = featuredArenaContainer.data("channel");
        if (featuredChannelSlug) {
          console.log("Loading featured arena feed:", featuredChannelSlug);
          try {
            await loadFeaturedArenaFeed(featuredChannelSlug);
            console.log("Featured arena feed loaded successfully");
          } catch (featuredArenaError) {
            console.error("Featured arena feed failed:", featuredArenaError);
          }
        } else {
          console.log("No featured arena channel slug found");
        }
      }
    } catch (error) {
      console.error("Error initializing arena feeds:", error);
    }
  }

  // Load ticker feed - get most recent block first
  function loadTickerFeed(channelSlug) {
    return new Promise((resolve, reject) => {
      // Fetch enough blocks to determine the newest one locally.
      fetch(
        `https://api.are.na/v2/channels/${channelSlug}?per=100`
      )
        .then((response) => {
          if (!response.ok) {
            throw new Error("Network response was not ok");
          }
          return response.json();
        })
        .then((data) => {
          const recentBlock = (data.contents || []).reduce((newestBlock, currentBlock) => {
            if (!newestBlock) {
              return currentBlock;
            }

            const newestTimestamp = new Date(
              newestBlock.updated_at || newestBlock.added_to_at || newestBlock.created_at || 0
            ).getTime();
            const currentTimestamp = new Date(
              currentBlock.updated_at || currentBlock.added_to_at || currentBlock.created_at || 0
            ).getTime();

            return currentTimestamp > newestTimestamp ? currentBlock : newestBlock;
          }, null);

          console.log("Ticker API - most recent block:", {
            channel: data.title,
            block_id: recentBlock?.id,
            created_at: recentBlock?.created_at,
            title: recentBlock?.title,
            description: recentBlock?.description,
          });
          displayTickerContent(data);
          resolve(data);
        })
        .catch((error) => {
          console.error("Error fetching ticker Arena data:", error);
          const tickerText = $("#arena-ticker-text");
          if (tickerText.length) {
            const fallback = $('<span class="ticker-sequence"><span class="ticker-item">Click to explore Are.na</span></span>');
            tickerText.empty().append(fallback, fallback.clone().attr("aria-hidden", "true"));
          }
          reject(error);
        });
    });
  }

  // Display two identical sequences for a continuous, gap-free marquee.
  function displayTickerContent(data) {
    const ticker = $("#arena-ticker-text");

    if (!data || !data.contents || data.contents.length === 0) {
      ticker.html('<span class="ticker-sequence"><span class="ticker-item">Click to explore Are.na</span></span>');
      return;
    }

    const items = data.contents
      .slice()
      .sort((a, b) => {
        const aDate = new Date(a.updated_at || a.added_to_at || a.created_at || 0).getTime();
        const bDate = new Date(b.updated_at || b.added_to_at || b.created_at || 0).getTime();
        return bDate - aDate;
      })
      .map((block) => block.description || block.title || (block.class === "Text" ? block.content : ""))
      .map((text) => String(text || "").replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim())
      .filter(Boolean)
      .slice(0, 8)
      .map((text) => text.length > 120 ? `${text.substring(0, 117)}…` : text);

    if (!items.length) items.push("Explore the latest additions on Are.na");

    const sequence = $('<span class="ticker-sequence" aria-hidden="true"></span>');
    items.forEach((text) => {
      $("<span></span>").addClass("ticker-item").text(text).appendTo(sequence);
    });
    sequence.attr("aria-hidden", "false");
    const duplicate = sequence.clone().attr("aria-hidden", "true");
    ticker.empty().append(sequence, duplicate);
    ticker.css("--ticker-duration", `${Math.max(32, items.join(" ").length * 0.16)}s`);
  }

  // Load main arena feed (for arena page)
  function loadMainArenaFeed(channelSlug) {
    return new Promise((resolve, reject) => {
      fetch(`https://api.are.na/v2/channels/${channelSlug}?per=100`)
        .then((response) => {
          if (!response.ok) {
            throw new Error("Network response was not ok");
          }
          return response.json();
        })
        .then((data) => {
          displayMainArenaContent(data); // Changed from displayArenaContent(data)
          resolve(data);
        })
        .catch((error) => {
          console.error("Error fetching main Arena data:", error);
          $("#arena-content").html(
            '<div class="error-message">Error loading Arena content. Please try again later.</div>'
          );
          reject(error);
        });
    });
  }

  // Load imgexhaust feed (for writing page)
  function loadImgexhaustFeed(channelSlug) {
    const container = $("#imgexhaust-feed");

    console.log("Starting imgexhaust load with channel:", channelSlug);
    console.log("Container exists:", container.length > 0);

    return new Promise((resolve, reject) => {
      // Show loading state
      container.html(
        '<div class="imgexhaust-item"><div class="post-title">Loading...</div></div>'
      );

      const apiUrl = `https://api.are.na/v2/channels/${channelSlug}?per=100`;
      console.log("Making request to:", apiUrl);

      fetch(apiUrl)
        .then((response) => {
          console.log("Imgexhaust response status:", response.status);
          console.log("Imgexhaust response ok:", response.ok);

          if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
          }
          return response.json();
        })
        .then((data) => {
          console.log("Imgexhaust raw data:", data);
          console.log(
            "Contents length:",
            data.contents ? data.contents.length : "no contents"
          );
          displayImgexhaustContent(data);
          resolve(data);
        })
        .catch((error) => {
          console.error("Detailed imgexhaust error:", error);
          container.html(`
            <div class="imgexhaust-item">
              <div class="post-title">Error: ${error.message}</div>
              <div class="post-meta">
                <span class="post-type">Error</span>
                <span class="post-date">—</span>
              </div>
            </div>
          `);
          reject(error);
        });
    });
  }

  // Load featured arena feed for the writing page's visual blog column
  function loadFeaturedArenaFeed(channelSlug) {
    const container = $("#featured-arena-feed");

    console.log("Starting featured arena load with channel:", channelSlug);

    return new Promise((resolve, reject) => {
      container.html(
        '<a class="featured-post" href="/arena/"><div class="post-content"><h3 class="post-title">Loading latest from Are.na...</h3></div></a>'
      );

      const apiUrl = `https://api.are.na/v2/channels/${channelSlug}?per=100`;

      fetch(apiUrl)
        .then((response) => {
          if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
          }
          return response.json();
        })
        .then((data) => {
          if (!data || !data.contents || data.contents.length === 0) {
            container.html(
              '<div class="featured-post"><div class="post-content"><p>No arena content available.</p></div></div>'
            );
            resolve(data);
            return;
          }

          const latestBlock = data.contents.reduce((newestBlock, currentBlock) => {
            if (!newestBlock) {
              return currentBlock;
            }

            const newestTimestamp = new Date(
              newestBlock.updated_at || newestBlock.added_to_at || newestBlock.created_at || 0
            ).getTime();
            const currentTimestamp = new Date(
              currentBlock.updated_at || currentBlock.added_to_at || currentBlock.created_at || 0
            ).getTime();

            return currentTimestamp > newestTimestamp ? currentBlock : newestBlock;
          }, null);
          const arenaBlockUrl = `https://www.are.na/block/${latestBlock.id}`;
          const imageUrl = latestBlock.image?.large?.url || latestBlock.image?.display?.url || "";

          let excerptText = "Recent addition to the arena feed.";
          if (latestBlock.description_html) {
            excerptText = latestBlock.description_html.replace(/<[^>]+>/g, " ");
          } else if (latestBlock.content) {
            excerptText = latestBlock.content;
          }

          const formattedDate = latestBlock.created_at
            ? new Date(latestBlock.created_at).toLocaleDateString("en-US", {
                year: "numeric",
                month: "2-digit",
              }).replace("/", "-")
            : "—";

          const blockHtml = `
            <div class="featured-post">
              ${imageUrl ? `<div class="post-image"><a href="${arenaBlockUrl}" target="_blank" rel="noopener noreferrer"><img src="${imageUrl}" alt="${latestBlock.title || "Arena block"}"></a></div>` : ""}
              <div class="post-content">
                <h3 class="post-title"><a href="${arenaBlockUrl}" target="_blank" rel="noopener noreferrer">${latestBlock.title || "Untitled"}</a></h3>
                <div class="post-excerpt">${excerptText.replace(/\s+/g, " ").trim().substring(0, 160)}${excerptText.length > 160 ? "..." : ""}</div>
                <div class="post-date">${formattedDate}</div>
              </div>
            </div>
          `;

          container.html(blockHtml);
          resolve(data);
        })
        .catch((error) => {
          container.html(
            '<a class="featured-post" href="/arena/"><div class="post-content"><p>Arena feed temporarily unavailable.</p></div></a>'
          );
          reject(error);
        });
    });
  }

  // Display the Arena content in the grid
  function displayArenaContent(data) {
    const container = $("#arena-content");
    container.empty();

    if (!data || !data.contents || data.contents.length === 0) {
      container.html(
        '<div class="empty-message">No content found in this Arena channel.</div>'
      );
      return;
    }

    // Set the page title
    document.title =
      data.title + " | " + document.title.split(" | ")[1] || "Arena";

    // Loop through and display each block
    data.contents.forEach((block) => {
      // Format date nicely
      const createdDate = new Date(block.created_at);
      const formattedDate = createdDate.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });

      let blockHtml = "";
      let blockText = block.title || "";

      // Determine appropriate content for block
      if (block.description) {
        blockText = block.description;
      } else if (block.content && block.class === "Text") {
        blockText =
          block.content.substring(0, 250) +
          (block.content.length > 250 ? "..." : "");
      } else if (block.source && block.source.url) {
        blockText = block.source.url;
      }

      if (block.class === "Image") {
        blockHtml = `
          <div class="arena-block image" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container">
              <a href="${
                block.source?.url || block.image.original.url
              }" target="_blank" rel="noopener noreferrer">
                <img src="${block.image.display.url}" alt="${
          block.title || "Arena image"
        }" />
              </a>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "—"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else if (block.class === "Text") {
        blockHtml = `
          <div class="arena-block text" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container text-placeholder">
              <div class="text-indicator">TEXT</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "Text"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else if (block.class === "Link") {
        if (block.image) {
          blockHtml = `
            <div class="arena-block link" data-id="${
              block.id
            }" data-type="${block.class.toLowerCase()}">
              <div class="arena-image-container">
                <a href="${
                  block.source.url
                }" target="_blank" rel="noopener noreferrer">
                  <img src="${block.image.display.url}" alt="${
            block.title || "Arena link"
          }" />
                </a>
              </div>
              <div class="arena-content-info">
                <div class="arena-title">${block.title || "Link"}</div>
                <div class="arena-description">${blockText}</div>
                <div class="arena-date">${formattedDate}</div>
              </div>
            </div>
          `;
        } else {
          blockHtml = `
            <div class="arena-block link" data-id="${
              block.id
            }" data-type="${block.class.toLowerCase()}">
              <div class="arena-image-container link-placeholder">
                <div class="link-indicator">LINK</div>
              </div>
              <div class="arena-content-info">
                <div class="arena-title">${block.title || "Link"}</div>
                <div class="arena-description">${blockText}</div>
                <div class="arena-date">${formattedDate}</div>
              </div>
            </div>
          `;
        }
      } else if (block.class === "Attachment") {
        blockHtml = `
          <div class="arena-block attachment" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container attachment-placeholder">
              <div class="attachment-indicator">FILE</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "Attachment"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else {
        blockHtml = `
          <div class="arena-block unknown" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container unknown-placeholder">
              <div class="unknown-indicator">${block.class}</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || block.class}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      }

      container.append(blockHtml);
    });

    // Add search functionality
    $(".arena-search").on("input", function () {
      const searchText = $(this).val().toLowerCase();
      $(".arena-block").each(function () {
        const blockText = $(this).text().toLowerCase();
        if (blockText.includes(searchText)) {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
    });
  }

  // Display imgexhaust content
  function displayImgexhaustContent(data) {
    console.log("displayImgexhaustContent called with:", data);

    const container = $("#imgexhaust-feed");

    if (!data || !data.contents || data.contents.length === 0) {
      console.log("No data or contents found");
      container.html(`
        <div class="imgexhaust-item">
          <div class="post-title">No content found</div>
          <div class="post-meta">
            <span class="post-type">—</span>
            <span class="post-date">—</span>
          </div>
        </div>
      `);
      return;
    }

    const blocks = data.contents.slice();
    let currentOrder = [];
    let resizeTimer = null;

    function shuffle(items) {
      const shuffled = items.slice();
      for (let index = shuffled.length - 1; index > 0; index -= 1) {
        const swapIndex = Math.floor(Math.random() * (index + 1));
        [shuffled[index], shuffled[swapIndex]] = [shuffled[swapIndex], shuffled[index]];
      }
      return shuffled;
    }

    function createBlock(block) {
      const createdDate = new Date(block.created_at);
      const formattedDate = createdDate
        .toLocaleDateString("en-US", {
          year: "numeric",
          month: "2-digit",
        })
        .replace(/\//g, "-");

      // Create arena block URL
      const arenaBlockUrl = `https://www.are.na/block/${block.id}`;

      const sourceLink = block.source?.url
        ? `<a href="${block.source.url}" target="_blank" rel="noopener noreferrer" class="post-source">Original source</a>`
        : "";

      return `
        <div class="imgexhaust-item">
          <div class="post-title">
            <a href="${arenaBlockUrl}" target="_blank" rel="noopener noreferrer">
              ${block.title || "Untitled"}
            </a>
          </div>
          <div class="post-meta">
            <span class="post-links">
              <a href="${arenaBlockUrl}" target="_blank" rel="noopener noreferrer" class="post-type">Are.na block</a>
              ${sourceLink}
            </span>
            <span class="post-date">${formattedDate}</span>
          </div>
        </div>
      `;
    }

    function fitBlocks(reshuffle = false) {
      if (reshuffle || !currentOrder.length) currentOrder = shuffle(blocks);
      container.empty();

      const availableHeight = container[0].clientHeight;
      for (const block of currentOrder) {
        const item = $(createBlock(block)).appendTo(container);
        if (availableHeight > 0 && container[0].scrollHeight > availableHeight) {
          item.remove();
          break;
        }
      }

      // A collapsed development layout should still expose useful content.
      if (!container.children().length && currentOrder.length) {
        container.append(createBlock(currentOrder[0]));
      }
    }

    requestAnimationFrame(() => requestAnimationFrame(() => fitBlocks(true)));
    window.setInterval(() => fitBlocks(true), 60000);
    new ResizeObserver(() => {
      window.clearTimeout(resizeTimer);
      resizeTimer = window.setTimeout(() => fitBlocks(false), 100);
    }).observe(container[0]);

    console.log("Imgexhaust content display complete");
  }

  // Display main arena content
  function displayMainArenaContent(data) {
    console.log("displayMainArenaContent called with:", data);

    const container = $("#arena-content");

    if (!data || !data.contents || data.contents.length === 0) {
      console.log("No data or contents found");
      container.html('<div class="loading-message">No content found</div>');
      return;
    }

    container.empty();

    // Reverse the order to show most recent first
    const blocks = data.contents.slice().reverse();
    console.log("Processing blocks (newest first):", blocks.length);

    blocks.forEach((block, index) => {
      // Format date nicely
      const createdDate = new Date(block.created_at);
      const formattedDate = createdDate.toLocaleDateString("en-US", {
        year: "numeric",
        month: "short",
        day: "numeric",
      });

      let blockHtml = "";
      let blockText = block.title || "";

      // Determine appropriate content for block
      if (block.description) {
        blockText = block.description;
      } else if (block.content && block.class === "Text") {
        blockText =
          block.content.substring(0, 250) +
          (block.content.length > 250 ? "..." : "");
      } else if (block.source && block.source.url) {
        blockText = block.source.url;
      }

      if (block.class === "Image") {
        blockHtml = `
          <div class="arena-block image" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container">
              <a href="${
                block.source?.url || block.image.original.url
              }" target="_blank" rel="noopener noreferrer">
                <img src="${block.image.display.url}" alt="${
          block.title || "Arena image"
        }" />
              </a>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "—"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else if (block.class === "Text") {
        blockHtml = `
          <div class="arena-block text" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container text-placeholder">
              <div class="text-indicator">TEXT</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "Text"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else if (block.class === "Link") {
        if (block.image) {
          blockHtml = `
            <div class="arena-block link" data-id="${
              block.id
            }" data-type="${block.class.toLowerCase()}">
              <div class="arena-image-container">
                <a href="${
                  block.source.url
                }" target="_blank" rel="noopener noreferrer">
                  <img src="${block.image.display.url}" alt="${
            block.title || "Arena link"
          }" />
                </a>
              </div>
              <div class="arena-content-info">
                <div class="arena-title">${block.title || "Link"}</div>
                <div class="arena-description">${blockText}</div>
                <div class="arena-date">${formattedDate}</div>
              </div>
            </div>
          `;
        } else {
          blockHtml = `
            <div class="arena-block link" data-id="${
              block.id
            }" data-type="${block.class.toLowerCase()}">
              <div class="arena-image-container link-placeholder">
                <div class="link-indicator">LINK</div>
              </div>
              <div class="arena-content-info">
                <div class="arena-title">${block.title || "Link"}</div>
                <div class="arena-description">${blockText}</div>
                <div class="arena-date">${formattedDate}</div>
              </div>
            </div>
          `;
        }
      } else if (block.class === "Attachment") {
        blockHtml = `
          <div class="arena-block attachment" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container attachment-placeholder">
              <div class="attachment-indicator">FILE</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || "Attachment"}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      } else {
        blockHtml = `
          <div class="arena-block unknown" data-id="${
            block.id
          }" data-type="${block.class.toLowerCase()}">
            <div class="arena-image-container unknown-placeholder">
              <div class="unknown-indicator">${block.class}</div>
            </div>
            <div class="arena-content-info">
              <div class="arena-title">${block.title || block.class}</div>
              <div class="arena-description">${blockText}</div>
              <div class="arena-date">${formattedDate}</div>
            </div>
          </div>
        `;
      }

      container.append(blockHtml);
    });

    // Add search functionality
    $(".arena-search").on("input", function () {
      const searchText = $(this).val().toLowerCase();
      $(".arena-block").each(function () {
        const blockText = $(this).text().toLowerCase();
        if (blockText.includes(searchText)) {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
    });
  }

  // Start the initialization process
  initializeArenaFeeds();
});
