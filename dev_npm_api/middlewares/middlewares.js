const jwt = require('jsonwebtoken');
const { responseData } = require("../helpers/responseData");
const fs = require('fs');
const moment = require('moment');
exports.verifyToken = async (req, res, next) => {
      const token = getTokenFromHeaders(req);
      if (!token) {
        return res.status(401).json(responseData("NOT_AUTHORIZED", {}, req, false));
      }
      try {
        const user = await verifyToken(token);
        if (user) {
          req.user = user;
            //const user_data = await User.findOne({ _id: user._id, status: 'active', forceLogout: false });
          next();
        } else {
            return res.status(409).json(responseData("UNAUTHENTICATED", {}, req, false));
        }
      } catch (error) {
        return res.json(responseData("NOT_AUTHORIZED", {}, req, false));
      }
};
exports.writeLog = async (req, res, next) => {
  try {
    if(process.env.ENABLE_CONSOLE){
      const startTime = process.hrtime();
      const originalSend = res.send;
      let originalResponse    = '';
      res.send = function(data) {
          originalResponse  = data;
          originalSend.apply(res, arguments);
      };
      res.on('finish', ()=>{
        const elapsedTime = process.hrtime(startTime);
        const elapsedTimeInMilliseconds = elapsedTime[0] * 1000 + elapsedTime[1] / 1e6;
        const filename = `api_data_logger_${moment().format('YYYY-MM-DD')}.log`;
        let data = `Time: ${moment().format('YYYY-MM-DD HH:mm:ss A')}\n\n`;
        data += `Duration: ${(elapsedTimeInMilliseconds).toFixed(3)}\n\n`;
        data += `IP Address: ${req.ip}\n\n`;
        data += `URL: ${req.url}\n\n`;
        data += `Method: ${req.method}\n\n`;
        data += `Bearer Token: ${req.headers.authorization}\n\n`;
        data += `Input: ${JSON.stringify(req.body)}\n\n`;
        if(req.files){
          data += `Attachment: ${JSON.stringify(req.files)}\n\n`;
        }
        data += `Output: ${originalResponse}\n\n`;
        fs.appendFileSync(`./logs/${filename}`, `${data}\n${'='.repeat(20)}\n\n`);
      });
    }
    next();
  } catch (error) {
    return res.json(responseData("ERROR_OCCUR", {'message':error?.message}, req, false));
  }
};
function getTokenFromHeaders(req) {
  return req.headers["authorization"]?.split(" ")[1] || null;
}

async function verifyToken(token) {
  return new Promise((resolve, reject) => {
    jwt.verify(token, process.env.JWT_SECRET, (err, user) => {
      if (err) {
        reject(err);
      } else {
        resolve(user);
      }
    });
  });
}
