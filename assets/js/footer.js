function showInfo(type) {
  const infoBox = document.getElementById("info-box");
  const infoText = document.getElementById("info-text");
  
  let text = "";

  switch (type) {
    case "plant":
      text = "Our Manufacturing Plant ensures top quality feed production with modern technology.";
      break;
    case "depots":
      text = "We have depots across the country to make distribution easier and faster.";
      break;
    case "dealers":
      text = "Find a dealer near you for genuine Astha Feed products.";
      break;
    case "become":
      text = "Join us as a dealer and grow your business with Astha Feed.";
      break;
    case "news":
      text = "Stay updated with our latest news and events.";
      break;
    case "gallery":
      text = "Explore our gallery showcasing our journey and achievements.";
      break;
    case "faq":
      text = "Check out our FAQ section for common questions and answers.";
      break;
    case "career":
      text = "We are hiring! Explore career opportunities with Astha Feed.";
      break;
    case "blog":
      text = "Read insightful blogs about animal nutrition and farming.";
      break;
    case "contact":
      text = "Reach out to us for any inquiries or support.";
      break;
    default:
      text = "Click a link to see details.";
  }

  infoText.innerText = text;
  infoBox.style.display = "block"; // show box
}



