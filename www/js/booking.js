document.addEventListener('DOMContentLoaded', () => {
  // Flash message
  const flash = document.getElementById('flash')
  const showFlash = (msg, color = 'bg-primary') => {
    flash.textContent = msg
    flash.className = `flash-message ${color}`
    flash.style.display = 'block'
    setTimeout(() => (flash.style.display = 'none'), 3000)
  }

  // Views toggle
  const businessViewBtn = document.getElementById('businessViewBtn')
  const customerViewBtn = document.getElementById('customerViewBtn')
  const businessView = document.getElementById('businessView')
  const customerView = document.getElementById('customerView')

  businessViewBtn.addEventListener('click', () => {
    businessView.classList.remove('hidden')
    customerView.classList.add('hidden')
    businessViewBtn.classList.add('bg-primary', 'text-white')
    customerViewBtn.classList.remove('bg-primary', 'text-white')
  })
  customerViewBtn.addEventListener('click', () => {
    customerView.classList.remove('hidden')
    businessView.classList.add('hidden')
    customerViewBtn.classList.add('bg-primary', 'text-white')
    businessViewBtn.classList.remove('bg-primary', 'text-white')
  })

  // Elements
  const bookingList = document.getElementById('bookingList')
  const statTotal = document.getElementById('statTotal')
  const statApproved = document.getElementById('statApproved')
  const statPending = document.getElementById('statPending')
  const statRejected = document.getElementById('statRejected')

  const peopleDisplay = document.getElementById('peopleCount')
  const minusBtn = document.getElementById('minusBtn')
  const plusBtn = document.getElementById('plusBtn')
  const calendar = document.getElementById('calendar')
  const timeSlots = document.querySelectorAll('#timeSlots button')
  const confirmBooking = document.getElementById('confirmBooking')

  const summaryDate = document.getElementById('summaryDate')
  const summaryTime = document.getElementById('summaryTime')
  const summaryPeople = document.getElementById('summaryPeople')
  const summaryName = document.getElementById('summaryName')
  const summaryEmail = document.getElementById('summaryEmail')
  const summaryPhone = document.getElementById('summaryPhone')

  const fullNameInput = document.getElementById('fullName')
  const emailInput = document.getElementById('email')
  const phoneInput = document.getElementById('phone')

  // State
  let selectedDate = null
  let selectedTime = null
  let people = 2
  let bookings = [
    {
      id: 1,
      name: 'John Doe',
      email: 'john@example.com',
      phone: '123456789',
      people: 3,
      date: 'Mon Feb 10 2025',
      time: '18:00',
      status: 'approved',
    },
    {
      id: 2,
      name: 'Sarah Smith',
      email: 'sarah@example.com',
      phone: '987654321',
      people: 2,
      date: 'Tue Feb 11 2025',
      time: '12:00',
      status: 'pending',
    },
    {
      id: 3,
      name: 'Michael Brown',
      email: 'michael@example.com',
      phone: '555666777',
      people: 5,
      date: 'Wed Feb 12 2025',
      time: '15:00',
      status: 'rejected',
    },
  ]

  // Calendar
  const today = new Date()
  const year = today.getFullYear()
  const month = today.getMonth()
  const firstDay = new Date(year, month, 1)
  const lastDay = new Date(year, month + 1, 0)
  const startDay = firstDay.getDay() || 7 // Sunday = 7
  const daysInMonth = lastDay.getDate()

  calendar.innerHTML = ''
  const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun']
  weekdays.forEach((day) => {
    const el = document.createElement('div')
    el.textContent = day
    el.className = 'text-xs text-gray-500 py-1'
    calendar.appendChild(el)
  })

  for (let i = 1; i < startDay; i++) calendar.appendChild(document.createElement('div'))

  for (let d = 1; d <= daysInMonth; d++) {
    const day = document.createElement('div')
    day.textContent = d
    day.className = 'py-2 cursor-pointer hover:bg-gray-100 rounded'
    day.addEventListener('click', () => {
      document
        .querySelectorAll('#calendar div.py-2')
        .forEach((el) => el.classList.remove('bg-primary', 'text-white'))
      day.classList.add('bg-primary', 'text-white')
      selectedDate = new Date(year, month, d).toDateString()
      summaryDate.textContent = selectedDate
    })
    calendar.appendChild(day)
  }

  // People counter
  minusBtn.addEventListener('click', () => {
    if (people > 1) people--
    peopleDisplay.textContent = people
    summaryPeople.textContent = people
  })
  plusBtn.addEventListener('click', () => {
    people++
    peopleDisplay.textContent = people
    summaryPeople.textContent = people
  })

  // Time selection
  timeSlots.forEach((btn) => {
    btn.addEventListener('click', () => {
      timeSlots.forEach((b) => b.classList.remove('bg-primary', 'text-white'))
      btn.classList.add('bg-primary', 'text-white')
      selectedTime = btn.textContent
      summaryTime.textContent = selectedTime
    })
  })

  // Live summary
  ;[fullNameInput, emailInput, phoneInput].forEach((input) => {
    input.addEventListener('input', () => {
      summaryName.textContent = fullNameInput.value || 'N/A'
      summaryEmail.textContent = emailInput.value || 'N/A'
      summaryPhone.textContent = phoneInput.value || 'N/A'
    })
  })

  // Confirm booking
  confirmBooking.addEventListener('click', () => {
    const name = fullNameInput.value.trim()
    const email = emailInput.value.trim()
    const phone = phoneInput.value.trim()

    if (!name || !email || !phone || !selectedDate || !selectedTime) {
      showFlash('Prosím vyplňte všechna pole a vyberte datum a čas', 'bg-red-500')
      return
    }

    const booking = {
      id: Date.now(),
      name,
      email,
      phone,
      people,
      date: selectedDate,
      time: selectedTime,
      status: 'pending',
    }
    bookings.unshift(booking)
    renderBookings()
    updateStats()
    showFlash('Booking request sent!')
    businessViewBtn.click()
  })

  // Render bookings in business view
  function renderBookings() {
    if (bookings.length === 0) {
      bookingList.innerHTML = '<p class="text-gray-500">No bookings yet.</p>'
      return
    }

    bookingList.innerHTML = ''
    bookings.forEach((b) => {
      const statusColor = {
        approved: 'bg-green-100 text-green-700',
        rejected: 'bg-red-100 text-red-700',
        pending: 'bg-yellow-100 text-yellow-700',
      }[b.status]

      const html = `
        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
          <div>
            <p class="font-medium text-gray-900">${b.name}</p>
            <p class="text-sm text-gray-500">${b.date} - ${b.time} (${b.people} people)</p>
          </div>
          <div class="flex items-center space-x-3">
            <span class="${statusColor} px-2 py-1 rounded text-xs capitalize">${b.status}</span>
            ${
              b.status === 'pending'
                ? `
              <button data-id="${b.id}" class="approve bg-green-100 text-green-700 px-3 py-1 rounded text-xs">Approve</button>
              <button data-id="${b.id}" class="reject bg-red-100 text-red-700 px-3 py-1 rounded text-xs">Reject</button>`
                : ''
            }
          </div>
        </div>`
      bookingList.insertAdjacentHTML('beforeend', html)
    })

    document.querySelectorAll('.approve').forEach((btn) => {
      btn.addEventListener('click', () => updateStatus(btn.dataset.id, 'approved'))
    })
    document.querySelectorAll('.reject').forEach((btn) => {
      btn.addEventListener('click', () => updateStatus(btn.dataset.id, 'rejected'))
    })
  }

  function updateStatus(id, status) {
    const booking = bookings.find((b) => b.id == id)
    if (!booking) return
    booking.status = status
    renderBookings()
    updateStats()
    showFlash(`Booking ${status}`)
  }

  function updateStats() {
    statTotal.textContent = bookings.length
    statApproved.textContent = bookings.filter((b) => b.status === 'approved').length
    statPending.textContent = bookings.filter((b) => b.status === 'pending').length
    statRejected.textContent = bookings.filter((b) => b.status === 'rejected').length
  }

  // Initial render
  renderBookings()
  updateStats()
})
