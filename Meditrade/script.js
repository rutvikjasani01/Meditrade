document.addEventListener("DOMContentLoaded", () => {
  alert("Welcome to Question Desk");

  const faqData = [
    {
      question: "Can this is approved website or not?",
      answer: "Yes, this is a government approved website."
    },
    {
      question: "You have any proof about it?",
      answer: "Here’s the approval certificate for reference:",
      image: "image/approvecerti.png"
    },
    {
      question: "Here is cash on delivery option or not?",
      answer: "There is a cash on delivery option."
    },
    {
      question: "Do you offer home delivery for medicines",
      answer: "We also offer home delivery."
    },
    {
      question: "Do I need a prescription to order medicine?",
      answer: "If medicine which cannot be given without the suggestion of a doctor, you should need a prescription."
    },
    {
      question: "Is my personal data safe on this website?",
      answer: "Yes, your personal data is safe if you do not share your username and password with anyone."
    },
    {
      question: "How do I contact customer support?",
      answer: "You can contact us by using email or mobile number."
    },
    {
      question: "I forgot my password — how can I reset it?",
      answer: "By clicking on the 'Forgot Password' link, you can reset your password."
    }
  ];

  const faqContainer = document.getElementById("faq-container");

  faqData.forEach((item) => {
    const faqItem = document.createElement("div");
    faqItem.classList.add("faq-item");

    const question = document.createElement("div");
    question.classList.add("faq-question");
    question.textContent = item.question;

    const answer = document.createElement("div");
    answer.classList.add("faq-answer");
    answer.style.display = "none";

    if (item.answer) {
      const answerText = document.createElement("p");
      answerText.textContent = item.answer;
      answer.appendChild(answerText);
    }

    if (item.image) {
      const img = document.createElement("img");
      img.src = item.image;
      img.alt = "Proof image";
      img.style.width = "100%";
      img.style.marginTop = "10px";
      answer.appendChild(img);
    }

    question.addEventListener("click", () => {
      
      document.querySelectorAll(".faq-answer").forEach((ans) => {
        ans.style.display = "none";
      });

 
      answer.style.display = "block";
    });

    faqItem.appendChild(question);
    faqItem.appendChild(answer);
    faqContainer.appendChild(faqItem);
  });
});
