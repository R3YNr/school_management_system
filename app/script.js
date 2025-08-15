// Get the sidebar element
const sidebar = document.querySelector(".sidebar");

// Get the button element
const btn = document.querySelector("#btn");

// Get the nav list elements
const navList = document.querySelectorAll(".nav-list li");

// Add an event listener to the button
btn.addEventListener("click", () => {
    // Toggle the open class on the sidebar
    sidebar.classList.toggle("open");
});

// Add an event listener to each nav list item
navList.forEach((item) => {
    item.addEventListener("click", (e) => {
        e.preventDefault();

          // Get the data-page attribute from the link
          const page = e.target.getAttribute("data-page");

          // Load the page content
          loadPage(page);
      });
  });
  

  // Function to load page content
function loadPage(page) {
    // Fetch the page content
    fetch(page)
        .then((response) => {
            // Check if the response is OK
            if (!response.ok) {
                throw new Error("Page not found");
            }
            // Return the response text
            return response.text();
        })
        .then((html) => {
            // Get the content element
            const content = document.querySelector(".content");
            // Set the content HTML
            content.innerHTML = html;
        })
        .catch((error) => {
            // Log the error
            console.error(error);
            // Display an error message
            const content = document.querySelector(".content");
            content.innerHTML = "<p>Error loading page</p>";
        });
}
