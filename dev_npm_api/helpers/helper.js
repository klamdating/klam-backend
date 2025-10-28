const { responseData } = require("./responseData");
const { validationResult } = require("express-validator");
const _ = require("lodash");
const dotenv = require("dotenv");
const crypto_ = require("crypto");
const fs = require('fs');
const util = require('util');
const moment = require('moment');
let ErrorCode = '';
const {  IVSRealTimeClient,CreateStageCommand,CreateParticipantTokenCommand,DeleteStageCommand  } = require('@aws-sdk/client-ivs-realtime');
const IVSRealTimeObj = new IVSRealTimeClient({
  region: process.env.AWS_REGION,
  credentials: {
    accessKeyId: process.env.AWS_ACCESS_KEY_ID,
    secretAccessKey: process.env.AWS_SECRET_KEY,
  },
});

const { Ivschat,CreateRoomCommand,CreateChatTokenCommand } = require('@aws-sdk/client-ivschat');
const IvsChatObj = new Ivschat({
  region: process.env.AWS_REGION,
  credentials: {
    accessKeyId: process.env.AWS_ACCESS_KEY_ID,
    secretAccessKey: process.env.AWS_SECRET_KEY,
  },
});

const Chance = require('chance');
const { QueryTypes } = require('sequelize');
dotenv.config();
const { sequelize } = require("./../models/index");

module.exports = {
  writeLog: async (data,type= "CHATSQL" ) => {
    try {
    if(process.env.ENABLE_CONSOLE){
      let fileName = '';
      switch (type) {
          case "CHATSQL": {
            fileName  =  `chat_sql_logger_${moment().format('YYYY-MM-DD')}.log`;
          }
      }
      const dir = './logs/';
      if (!fs.existsSync(dir)){
          fs.mkdirSync(dir);
      }
      const stream 		= 		fs.createWriteStream(dir + fileName , {flags : 'a'});
      stream.write(`Time: ${moment().format('YYYY-MM-DD HH:mm:ss A')}\n\n`);
      stream.write(util.format(`${data}\n${'='.repeat(20)}\n\n`));
      stream.on('finish', () => {
        stream.end();
      });
      stream.on('error', (err) => {
        stream.end();
      });
    }
  } catch (error) {
		console.log(error);
	}
  },
  validatorMiddleware: (req, res, next) => {
    const errors = validationResult(req);
    if (!errors.isEmpty()) {
      return res
        .status(200)
        .json(responseData(errors.errors[0].msg, {}, req, false));
    } else {
      next();
    }
  },
  createChatToken: async (userId, roomIdentifier, nickName, profilePic) => {
    const params = {
      "attributes": {
        "displayName": nickName,
        profilePic
      },
      capabilities: ["SEND_MESSAGE"],
      roomIdentifier: roomIdentifier,
      userId
    };
    const createChatToken                =    new CreateChatTokenCommand(params);
    const createChatTokenResponse        =    await IvsChatObj.send(createChatToken);
    delete createChatTokenResponse['$metadata'];
    return createChatTokenResponse;
  },
  createStage: async (userId) => {
    const chance = new Chance();
    let name = chance.word({ length: 10 });
    name = `${name}-${userId}`;
    const stageParams = {
      name
    };
    const createStageCommand  =    new CreateStageCommand(stageParams);
    const ivs                 =    await IVSRealTimeObj.send(createStageCommand);
    if (ivs) {
      const participantTokenParams = {
        "capabilities": ["PUBLISH", "SUBSCRIBE"],
        "duration": 20160,
        "stageArn": ivs?.stage?.arn,
        userId
      };
      const createParticipantTokenCommand  =    new CreateParticipantTokenCommand(participantTokenParams);
      const participantToken               =    await IVSRealTimeObj.send(createParticipantTokenCommand);
      const createRoomCommand              =    new CreateRoomCommand(stageParams);
      const room                           =    await IvsChatObj.send(createRoomCommand);
      return { ...ivs, ...participantToken, room }
    } else {
      console.error('Error creating stage:', err);
    }
  },
  joinStage: async (userId, arn) => {
    const participantTokenParams = {
      "capabilities": ["SUBSCRIBE"],
      "stageArn": arn,
      userId
    };
    const createParticipantTokenCommand  =    new CreateParticipantTokenCommand(participantTokenParams);
    const participantToken               =    await IVSRealTimeObj.send(createParticipantTokenCommand);
    return participantToken;
  },
  deleteStage: async (arn) => {
    const stageParams = {
      arn
    };
    const deleteStageCommand  =    new DeleteStageCommand(stageParams);
    await IVSRealTimeObj.send(deleteStageCommand);
  },
  getUserDetails: async (userId) => {
    const  sql            =   "SELECT users.full_name as fullName,user_photos.thumb as thumb FROM users LEFT JOIN user_photos on(users.id=user_photos.user_id and user_photos.is_primary = 1) WHERE user_id = '" + userId + "'";
    const  userDetails    =     await sequelize.query(sql,{ type: QueryTypes.SELECT });
    if(userDetails){
      userDetails[0].imageUrl   = process.env.SERVER_URL + '/public/uploads/users/'+userId+'/'+userDetails[0]['thumb'];
      return userDetails[0];
    }else{
      return {};
    }
  },
  getStages: async (stageId =0,userId =0,req=null) => {

    const page                       =    req && parseInt(req.query.page) || 1;
    const limit                      =     req && parseInt(req.query.limit) || 1;
    const offset                    =     (page-1) * limit;
    let where  = '';
    let whereTotal  = '';
    if(stageId > 0){
       where += " AND stages.id = '" + stageId + "'";
    }else{
       whereTotal += " AND stages.user_id != '" + userId + "' ORDER BY stages.created_at DESC";
       where += " AND stages.user_id != '" + userId + "' ORDER BY stages.created_at DESC LIMIT "+limit+" OFFSET " + offset;
    }
    const  sql            =   "SELECT stages.id as stageId,stages.arn as arn,stages.name as name,stages.title as title,stages.roomIdentifier as roomIdentifier,stages.roomId as roomId,users.id as userId,users.full_name as fullName,user_photos.thumb as thumb FROM stages LEFT JOIN users ON (stages.user_id = users.id) LEFT JOIN user_photos ON(users.id=user_photos.user_id and user_photos.is_primary = 1) WHERE stages.status = 1"+where;



    const  stageDetails    =     await sequelize.query(sql,{ type: QueryTypes.SELECT });
    if(stageId>0){
      if(stageDetails.length){
        stageDetails[0].imageUrl   = process.env.SERVER_URL + '/public/uploads/users/'+stageDetails[0]['userId']+'/'+stageDetails[0]['thumb'];
        return stageDetails[0];
      }else{
        return {};
      }
    }else{
      const  sqlCount                  =   "SELECT count(*) as total FROM stages WHERE stages.status = 1"+ whereTotal;
      const  countResult                =    await sequelize.query(sqlCount,{ type: QueryTypes.SELECT });
      var reArrangedData  = [];
      if(stageDetails.length > 0){
        for (var obj of stageDetails) {
          obj.imageUrl   = process.env.SERVER_URL + '/public/uploads/users/'+obj['userId']+'/'+obj['thumb'];
          reArrangedData.push(obj);
        }
      }
      const totalPages  =   Math.ceil(countResult[0]['total'] / limit);
      let   prevPage    =   null;
      let   nextPage    =   null;
      if((page-1) > 0 && (page-1) <= totalPages){
        prevPage = page-1;
      }
      if((page+1) > 0 && (page+1) <= totalPages){
        nextPage = page+1;
      }
      return {
        docs:reArrangedData,
        totalDocs: countResult[0]['total'],
        limit: limit,
        page: page,
        totalPages: totalPages,
        prevPage: prevPage,
        nextPage: nextPage
    };
    }
  },
  generateTokenZego: async(userId, effectiveTimeInSeconds, payload) => {
    const appId     =   Number(process.env.ZEGO_APP_ID);
    const secret    =   process.env.ZEGO_SERVER_SECRET;
    if (!appId || typeof appId !== 'number') { // Check if appID is valid
        throw {
            errorCode: ErrorCode.appIDInvalid,
            errorMessage: 'appID invalid'
        };
    }
    if (!secret || typeof secret !== 'string' || secret.length !== 32) { // Check if secret is valid
      throw {
          errorCode: ErrorCode.secretInvalid,
          errorMessage: 'secret must be a 32 byte string'
      };
    }
    if (!userId || typeof userId !== 'string') { // Check if userId is valid
        throw {
            errorCode: ErrorCode.userIDInvalid,
            errorMessage: 'userId invalid'
        };
    }
    if (!effectiveTimeInSeconds || typeof effectiveTimeInSeconds !== 'number') { // Check if effectiveTimeInSeconds is valid
        throw {
            errorCode: ErrorCode.effectiveTimeInSecondsInvalid,
            errorMessage: 'effectiveTimeInSeconds invalid'
        };
    }
    var createTime = Math.floor(new Date().getTime() / 1000); // Get current time in seconds
    var tokenInfo = { // Create object with token information
        app_id: appId,
        user_id: userId,
        nonce: RndNum(-2147483648, 2147483647),
        ctime: createTime,
        expire: createTime + effectiveTimeInSeconds,
        payload: payload || ''
    };
    var plaintText = JSON.stringify(tokenInfo); // Convert tokenInfo object to JSON string
    //console.log('plain text: ', plaintText);
    var iv = makeRandomIv(); // Generate random 16 character string for iv
    //console.log('iv', iv);
    var encryptBuf = aesEncrypt(plaintText, secret, iv); // Encrypt JSON string using AES encryption function
    var _a = [new Uint8Array(8), new Uint8Array(2), new Uint8Array(2)], b1 = _a[0], b2 = _a[1], b3 = _a[2];
    new DataView(b1.buffer).setBigInt64(0, BigInt(tokenInfo.expire), false); // Set expire time in binary format
    new DataView(b2.buffer).setUint16(0, iv.length, false); // Set length of iv in binary format
    new DataView(b3.buffer).setUint16(0, encryptBuf.byteLength, false); // Set length of encrypted information in binary format
    var buf = Buffer.concat([ // Concatenate all binary data
        Buffer.from(b1),
        Buffer.from(b2),
        Buffer.from(iv),
        Buffer.from(b3),
        Buffer.from(encryptBuf),
    ]);
    var dv = new DataView(Uint8Array.from(buf).buffer); // Create DataView object from binary data
    // console.log('-----------------');
    // console.log('-------getBigInt64----------', dv.getBigInt64(0));
    // console.log('-----------------');
    // console.log('-------getUint16----------', dv.getUint16(8));
    // console.log('-----------------');
    return '04' + Buffer.from(dv.buffer).toString('base64'); // Return final token string in Base64 format
}
};

(function (ErrorCode) {
  ErrorCode[ErrorCode["success"] = 0] = "success";
  ErrorCode[ErrorCode["appIDInvalid"] = 1] = "appIDInvalid";
  ErrorCode[ErrorCode["userIDInvalid"] = 3] = "userIDInvalid";
  ErrorCode[ErrorCode["secretInvalid"] = 5] = "secretInvalid";
  ErrorCode[ErrorCode["effectiveTimeInSecondsInvalid"] = 6] = "effectiveTimeInSecondsInvalid";
})(ErrorCode || (ErrorCode = {}));
function RndNum(a, b) { // Function to return random number within given range
  return Math.ceil((a + (b - a)) * Math.random());
}
// Function to generate random 16 character string
function makeRandomIv() {
  var str = '0123456789abcdefghijklmnopqrstuvwxyz';
  var result = [];
  for (var i = 0; i < 16; i++) {
      var r = Math.floor(Math.random() * str.length);
      result.push(str.charAt(r));
  }
  return result.join('');
}
// Function to determine algorithm based on length of secret key (16, 24 or 32 bytes)
function getAlgorithm(keyBase64) {
  var key = Buffer.from(keyBase64);
  switch (key.length) {
      case 16:
          return 'aes-128-cbc';
      case 24:
          return 'aes-192-cbc';
      case 32:
          return 'aes-256-cbc';
  }
  throw new Error('Invalid key length: ' + key.length);
}
// AES encryption function using CBC/PKCS5Padding mode
function aesEncrypt(plainText, key, iv) {
  var cipher = crypto_.createCipheriv(getAlgorithm(key), key, iv);
  cipher.setAutoPadding(true);
  var encrypted = cipher.update(plainText);
  var final = cipher.final();
  var out = Buffer.concat([encrypted, final]);
  return Uint8Array.from(out).buffer;
}
