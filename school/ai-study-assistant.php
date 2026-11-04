<?php
// school/ai-study-assistant.php - AI Pedagogy & Lesson Assistant
require_once 'includes/db.php';
school_auth_check();
$schoolId = get_school_id();
$activeNav = 'ai-study-assistant';
$pageTitle = 'AI Pedagogy & Lesson Assistant';
$breadcrumb = 'Smart & AI Features';

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<div id="main-wrapper" class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
  <?php require_once 'includes/topbar.php'; ?>
  <main class="flex-1 overflow-y-auto overflow-x-hidden bg-slate-50/70 p-4 sm:p-6 lg:p-8">
    <div class="max-w-7xl mx-auto w-full">

      <!-- Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-900 tracking-tight" data-i18n="nav_ai_assistant">AI Pedagogy & Lesson Assistant</h1>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-orange-50 text-[#E8752F] border border-orange-200 uppercase">
              Teacher Copilot
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Smart curriculum assistant for educators — lesson planning, CDC rubrics, and bilingual conceptual explainers</p>
        </div>
      </div>

      <!-- Main Assistant Console Container -->
      <div class="bg-white rounded-3xl border border-slate-200/80 shadow-md flex flex-col h-[650px] overflow-hidden">
        <!-- Conversation Header -->
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
          <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-orange-100 text-[#E8752F] flex items-center justify-center">
              <i data-lucide="bot" class="w-4 h-4"></i>
            </div>
            <div>
              <h3 class="font-bold text-slate-900 text-xs">Sanskaar Pedagogy Assistant (Nepal CDC Engine)</h3>
              <p class="text-[10px] text-emerald-600 font-semibold">Trained on CDC syllabus grids, NEB marking rubrics & Nepali bilingual vocabulary</p>
            </div>
          </div>
          <button onclick="clearChat()" class="text-xs text-slate-400 hover:text-slate-600 font-semibold">Clear</button>
        </div>

        <!-- Chat Stream Area -->
        <div id="chat-messages-container" class="flex-1 p-5 overflow-y-auto space-y-4 text-xs">
          <!-- Assistant Welcome -->
          <div class="flex items-start gap-3">
            <div class="w-7 h-7 rounded-lg bg-orange-100 text-[#E8752F] flex items-center justify-center shrink-0 mt-0.5">
              <i data-lucide="bot" class="w-4 h-4"></i>
            </div>
            <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 max-w-2xl text-slate-800 space-y-2 leading-relaxed">
              <p>
                <strong>नमस्ते शिक्षक साथीहरू!</strong> I am your Sanskaar AI Lesson & Pedagogy Copilot. How can I support your classroom instruction today?
              </p>
              <div class="pt-2 flex flex-wrap gap-2">
                <button onclick="sendPrompt('Draft a 45-minute lesson plan for Class 10 Compulsory Mathematics on Compound Interest')" class="px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-slate-700 hover:bg-orange-50 hover:border-orange-200 text-[11px] font-medium transition-colors">
                  Lesson Plan: Compound Interest (45m)
                </button>
                <button onclick="sendPrompt('Generate 5 viva-voce questions for Class 10 Ohm\'s Law laboratory practical')" class="px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-slate-700 hover:bg-orange-50 hover:border-orange-200 text-[11px] font-medium transition-colors">
                  Viva Questions: Ohm's Law Experiment
                </button>
                <button onclick="sendPrompt('Explain the SEE letter grading system in simple terms for a parent meeting in Nepali')" class="px-2.5 py-1 bg-white border border-slate-200 rounded-lg text-slate-700 hover:bg-orange-50 hover:border-orange-200 text-[11px] font-medium transition-colors">
                  नेपालीमा SEE ग्रेडिङ व्याख्या (PTM)
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Chat Input Bar -->
        <div class="p-3.5 border-t border-slate-100 bg-white">
          <form onsubmit="handleSend(event)" class="flex items-center gap-2">
            <input 
              type="text" 
              id="assistant-input"
              placeholder="Ask for lesson plans, viva questions, rubrics or bilingual problem translations..." 
              class="flex-1 px-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-[#E8752F] text-slate-900"
            >
            <button type="submit" class="px-4 py-2.5 bg-[#E8752F] hover:bg-[#D46320] text-white rounded-xl font-bold text-xs transition-colors shadow-sm flex items-center gap-1.5 shrink-0">
              <span>Send</span>
              <i data-lucide="send" class="w-3.5 h-3.5"></i>
            </button>
          </form>
        </div>
      </div>

    </div>

<script>
function sendPrompt(text) {
  document.getElementById('assistant-input').value = text;
  handleSend(new Event('submit'));
}

function clearChat() {
  const container = document.getElementById('chat-messages-container');
  container.innerHTML = `
    <div class="flex items-start gap-3">
      <div class="w-7 h-7 rounded-lg bg-orange-100 text-[#E8752F] flex items-center justify-center shrink-0 mt-0.5">
        <i data-lucide="bot" class="w-4 h-4"></i>
      </div>
      <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 max-w-2xl text-slate-800 space-y-2 leading-relaxed">
        <p><strong>Chat Cleared.</strong> How can I assist you with curriculum planning today?</p>
      </div>
    </div>
  `;
  if (window.lucide) lucide.createIcons();
}

function handleSend(e) {
  if (e) e.preventDefault();
  const input = document.getElementById('assistant-input');
  const query = input.value.trim();
  if (!query) return;

  const container = document.getElementById('chat-messages-container');

  // Append user bubble
  container.innerHTML += `
    <div class="flex items-start justify-end gap-3">
      <div class="bg-[#E8752F] text-white rounded-2xl p-3.5 max-w-xl text-xs leading-relaxed">
        ${escapeHtml(query)}
      </div>
    </div>
  `;
  input.value = '';
  container.scrollTop = container.scrollHeight;

  // Simulate instant responses based on query
  setTimeout(() => {
    let reply = `Here is the structured lesson recommendation for <strong>"${escapeHtml(query)}"</strong>:<br><br>`;
    if (query.toLowerCase().includes('compound interest') || query.toLowerCase().includes('lesson plan')) {
      reply += `
        <strong>Topic:</strong> Compound Interest (चक्रवृद्धि ब्याज) - Class 10 Math<br>
        <strong>Duration:</strong> 45 Minutes • CDC Unit 3<br>
        <strong>1. Behavioral Objectives:</strong> Students will be able to distinguish between simple and compound interest, and apply the annual formula \\(A = P(1 + \\frac{R}{100})^T\\).<br>
        <strong>2. Instructional Materials:</strong> Graph charts illustrating linear vs exponential curves, simulated passbook statements.<br>
        <strong>3. Classroom Activities (30 min):</strong><br>
        - Contrast Simple Interest (5 min)<br>
        - Derivation of Annual Compound Amount (15 min)<br>
        - Guided solving of CDC Exercise 3.1 Problem 4 (10 min)<br>
        <strong>4. Evaluation (10 min):</strong> Quick 2-question quiz on semi-annual calculation.
      `;
    } else if (query.toLowerCase().includes('ohm') || query.toLowerCase().includes('viva')) {
      reply += `
        <strong>Ohm's Law Laboratory Viva-Voce Questions:</strong><br>
        1. <em>State Ohm's Law and mention its physical limitations (constant temperature).</em><br>
        2. <em>Why is an ammeter always connected in series while a voltmeter is in parallel?</em><br>
        3. <em>What does the slope of a V-I graph represent?</em><br>
        4. <em>What happens to the resistance of a conductor when its length is doubled?</em><br>
        5. <em>Define one Ohm of electrical resistance in SI units.</em>
      `;
    } else {
      reply += `
        <strong>नेपालीमा SEE लेटर ग्रेडिङ प्रणाली विवरण:</strong><br>
        - <strong>A+ (९०% वा माथि):</strong> ४.० जिपिए (सर्वोत्कृष्ट)<br>
        - <strong>A (८०% देखि ९०% सम्म):</strong> ३.६ जिपिए (उत्कृष्ट)<br>
        - <strong>B+ (७०% देखि ८०% सम्म):</strong> ३.२ जिपिए (धेरै राम्रो)<br>
        - <strong>३५% भन्दा कम (NG - Non-Graded):</strong> मूल प्रमाणपत्र पाउन पुनः परीक्षा दिनुपर्नेछ। थ्योरीमा कम्तीमा २७/७५ अनिवार्य ल्याउनुपर्छ।
      `;
    }

    container.innerHTML += `
      <div class="flex items-start gap-3">
        <div class="w-7 h-7 rounded-lg bg-orange-100 text-[#E8752F] flex items-center justify-center shrink-0 mt-0.5">
          <i data-lucide="bot" class="w-4 h-4"></i>
        </div>
        <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 max-w-2xl text-slate-800 space-y-2 leading-relaxed">
          ${reply}
        </div>
      </div>
    `;
    if (window.lucide) lucide.createIcons();
    container.scrollTop = container.scrollHeight;
  }, 400);
}

function escapeHtml(text) {
  const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
  return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}
</script>

<?php require_once 'includes/footer.php'; ?>