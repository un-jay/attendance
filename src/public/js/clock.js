// 画面の時計を進める。打刻の時刻はサーバーが決めるので、ここの値は送らない
const time = document.getElementById('clock-time');
const date = document.getElementById('clock-date');
const offset = new Date(time.dateTime).getTime() - Date.now();
const format = (options) => new Intl.DateTimeFormat('ja-JP', { timeZone: 'Asia/Tokyo', ...options });
const timeFormat = format({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
const dateFormat = format({ year: 'numeric', month: 'long', day: 'numeric', weekday: 'short' });

setInterval(() => {
    const now = new Date(Date.now() + offset);
    time.textContent = timeFormat.format(now);
    date.textContent = dateFormat.format(now);
}, 1000);
